<?php

namespace App\Actions\AgentApproval;

use App\Actions\AgentApproval\Data\AgentActionResultData;
use App\Actions\AgentApproval\Data\ProposedSubtaskData;
use App\Actions\AgentApproval\Data\ProposedTaskChangeData;
use App\Actions\AgentApproval\Data\ProposeSubtasksData;
use App\Actions\AgentApproval\Data\ProposeTaskChangesData;
use App\Actions\AgentApproval\Data\ProposeTasksData;
use App\Actions\AgentApproval\Data\ProposeTaskStatusChangeData;
use App\Actions\AgentApproval\Data\SaveProjectFileData;
use App\Actions\AgentApproval\Helpers\CanonicalAgentAction;
use App\Actions\AgentApproval\Helpers\CarryOutAgentAction;
use App\Actions\AgentApproval\Helpers\DescribeAgentApproval;
use App\Actions\AgentApproval\Helpers\GenerateAgentApprovalPublicId;
use App\Actions\AgentApproval\Helpers\ResolveApprovalConversation;
use App\Actions\Container\Helpers\ContainerViewer;
use App\Actions\Container\Helpers\EnsureContainerAcceptsNewTasks;
use App\Actions\Conversation\Helpers\PostConversationMessage;
use App\Actions\Conversation\Helpers\ResolveMessageRecipient;
use App\Actions\Routine\Data\CreateRoutineData;
use App\Actions\Routine\Helpers\RoutineMail;
use App\Actions\Routine\Helpers\RoutineProposal;
use App\Actions\Task\Helpers\ResolveTaskViewContainer;
use App\Actions\Task\Helpers\TaskSubtaskHelper;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Enums\AgentActionOutcome;
use App\Enums\AgentApprovalKind;
use App\Enums\AgentApprovalStatus;
use App\Enums\ConversationMessageKind;
use App\Enums\RoutineChangeProposal;
use App\Enums\RoutinePermission;
use App\Enums\TaskChangeField;
use App\Enums\UserKind;
use App\Models\AiApproval;
use App\Models\AiConnection;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ProjectFile;
use App\Models\Status;
use App\Models\Tag;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * An agent's write action during a run, done or proposed as the run's mode for the tool says
 * (`AiRun::toolMode()`): `do_it` does it straight away through `CarryOutAgentAction`, as the
 * person the run works for, with no approval; `ask_first` stores it as an approval for them;
 * `off` refuses. Each method checks the action fits first, either way.
 */
class ProposeAgentAction
{
    /**
     * How many changes one run may propose, so an agent cannot flood an inbox. Actions done
     * straight away don't count.
     */
    public const int MAX_PER_RUN = 5;

    public function __construct(
        private readonly CanonicalAgentAction $canonicalAgentAction,
        private readonly DescribeAgentApproval $describeAgentApproval,
        private readonly GenerateAgentApprovalPublicId $generateAgentApprovalPublicId,
        private readonly ResolveApprovalConversation $resolveApprovalConversation,
        private readonly PostConversationMessage $postConversationMessage,
        private readonly TaskSubtaskHelper $subtasks,
        private readonly EnsureContainerAcceptsNewTasks $ensureContainerAcceptsNewTasks,
        private readonly CarryOutAgentAction $carryOutAgentAction,
        private readonly ResolveMessageRecipient $resolveMessageRecipient,
        private readonly RoutineMail $routineMail,
        private readonly RoutineProposal $routineProposal,
        private readonly ResolveTaskViewContainer $resolveTaskViewContainer,
        private readonly ContainerViewer $containerViewer,
    ) {}

    /**
     * A call to a tool of an outside MCP server ticked on the run's agent, for the person the
     * run works for to approve: the connection, the tool and the exact arguments.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     * @param  array<string, mixed>  $arguments
     *
     * @throws ValidationException when the run proposed its share
     */
    public function outsideTool(AiRun $run, User $requester, User $agentUser, AiConnection $connection, string $tool, array $arguments): AgentActionResultData
    {
        return $this->propose($run, $requester, $agentUser, null, AgentApprovalKind::OutsideTool, [
            'connection' => ['id' => $connection->id, 'public_id' => $connection->public_id, 'name' => $connection->name],
            'tool' => $tool,
            'arguments' => $arguments,
        ]);
    }

    /**
     * Subtasks under a task the run may write on.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     *
     * @throws ValidationException when the task cannot take these subtasks, or the run proposed its share
     * @throws AuthorizationException when the mode is off
     */
    public function subtasks(AiRun $run, User $requester, User $agentUser, Task $task, ProposeSubtasksData $data, RoutinePermission $mode = RoutinePermission::AskFirst): AgentActionResultData
    {
        $task->loadMissing('container');

        $this->subtasks->ensureCanAddSubtask($task, count($data->subtasks));
        $this->ensureContainerAcceptsNewTasks->handle($task->container);

        return $this->actOrPropose($mode, $run, $requester, $agentUser, AgentApprovalKind::CreateSubtasks, [
            'task' => $this->taskSnapshot($task),
            'subtasks' => ProposedSubtaskData::toStoredList($data->subtasks),
        ], $task);
    }

    /**
     * New tasks in a container the run can reach, such as from a chat.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     * @param  Container  $container  a container the run may reach, from `RunGatewayContext::container()`
     *
     * @throws ValidationException when the container takes no new tasks, or the run proposed its share
     * @throws AuthorizationException when the mode is off
     */
    public function tasks(AiRun $run, User $requester, User $agentUser, Container $container, ProposeTasksData $data, RoutinePermission $mode = RoutinePermission::AskFirst): AgentActionResultData
    {
        $this->ensureContainerAcceptsNewTasks->handle($container);

        return $this->actOrPropose($mode, $run, $requester, $agentUser, AgentApprovalKind::CreateTasks, [
            'container' => $this->containerSnapshot($container),
            'tasks' => ProposedSubtaskData::toStoredList($data->tasks),
        ]);
    }

    /**
     * Moving a task the run may write on to another status in its status set.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     *
     * @throws ValidationException when the status is not in the task's status set, the task is
     *                             already in it, or the run proposed its share
     * @throws AuthorizationException when the mode is off
     */
    public function statusChange(AiRun $run, User $requester, User $agentUser, Task $task, ProposeTaskStatusChangeData $data, RoutinePermission $mode = RoutinePermission::AskFirst): AgentActionResultData
    {
        $task->loadMissing(['status', 'container.statusSet.statuses']);
        $toStatus = $this->statusOf($task, $data->status, 'status');

        if ((int) $toStatus->id === (int) $task->status_id) {
            throw ValidationException::withMessages([
                'status' => ["The task is already in {$toStatus->name}."],
            ]);
        }

        return $this->actOrPropose($mode, $run, $requester, $agentUser, AgentApprovalKind::ChangeTaskStatus, [
            'task' => $this->taskSnapshot($task),
            'from_status' => ['id' => $task->status->id, 'name' => $task->status->name],
            'to_status' => ['id' => $toStatus->id, 'name' => $toStatus->name],
        ], $task);
    }

    /**
     * Changes to several tasks the run may write on, in one approval: each task's title,
     * description, type, priority, ROI, due date, time estimate, sprint points, team, tags,
     * assignees, stakeholders or status, stored as before and after per field (the before is for
     * the card; approving applies the after). Fields that would not change are left out.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     * @param  Collection<string, Task>  $tasks  the tasks the changes name, by public id, each one the run may write on
     *
     * @throws ValidationException when a task is named twice, a change doesn't fit its task, a task
     *                             would not change, or the run proposed its share
     * @throws AuthorizationException when the mode is off
     */
    public function taskChanges(AiRun $run, User $requester, User $agentUser, Collection $tasks, ProposeTaskChangesData $data, RoutinePermission $mode = RoutinePermission::AskFirst): AgentActionResultData
    {
        $named = array_map(fn (ProposedTaskChangeData $change): string => $change->task, $data->changes);

        if (count($named) !== count(array_unique($named))) {
            throw ValidationException::withMessages(['changes' => ['Name each task once, with all its changes.']]);
        }

        $tasks->loadMissing([
            'status',
            'container.statusSet.statuses',
            'assignees:id,name',
            'stakeholders:id,name',
            'team:id,key,name',
            'tags:id,public_id,name,normalized_name,container_id',
        ]);
        $people = $this->peopleNamed($requester, $data);
        $teams = $this->teamsNamed($requester, $data);

        $entries = array_map(
            fn (ProposedTaskChangeData $change): array => $this->taskChangeEntry($run, $requester, $tasks->get($change->task), $change, $people, $teams),
            $data->changes,
        );

        return $this->actOrPropose($mode, $run, $requester, $agentUser, AgentApprovalKind::UpdateTasks, [
            'changes' => array_values($entries),
        ]);
    }

    /**
     * One task's entry in an `update_tasks` action: the task, and each field that changes in
     * `TaskChangeField` order, with its before and after in words and the value approving sets.
     *
     * @param  array<string, User>  $people  from `peopleNamed()`
     * @param  array<string, Team>  $teams  from `teamsNamed()`
     * @return array{task: array{id: int, public_id: string, title: string}, fields: list<array{field: string, from: string|null, to: string|null, value: int|string|array<array-key, mixed>|null}>}
     *
     * @throws ValidationException
     */
    private function taskChangeEntry(AiRun $run, User $requester, Task $task, ProposedTaskChangeData $change, array $people, array $teams): array
    {
        if ($change->assignee !== null && $change->assignees !== null) {
            throw ValidationException::withMessages(['changes' => ["Give either assignee or assignees for \"{$task->title}\", not both."]]);
        }

        $fields = [];

        if ($change->title !== null) {
            $title = trim($change->title);

            if ($title !== $task->title) {
                $fields[] = $this->fieldChange(TaskChangeField::Title, $task->title, $title, $title);
            }
        }

        if ($change->description !== null) {
            $currentDescription = $task->description === '' ? null : $task->description;
            $proposedDescription = ($change->description === '' || $this->nameKey($change->description) === ProposedTaskChangeData::NONE)
                ? null
                : $change->description;

            if ($proposedDescription !== $currentDescription) {
                $fields[] = $this->fieldChange(TaskChangeField::Description, $currentDescription, $proposedDescription, $proposedDescription);
            }
        }

        if ($change->type !== null && $change->type !== $task->type->value) {
            $fields[] = $this->fieldChange(TaskChangeField::Type, Str::ucfirst($task->type->value), Str::ucfirst($change->type), $change->type);
        }

        if ($change->priority !== null) {
            $priority = $change->priority === ProposedTaskChangeData::NONE ? null : $change->priority;

            if ($priority !== $task->priority?->value) {
                $fields[] = $this->fieldChange(TaskChangeField::Priority, $task->priority === null ? null : Str::ucfirst($task->priority->value), $priority === null ? null : Str::ucfirst($priority), $priority);
            }
        }

        if ($change->roi !== null) {
            $roi = $change->roi === ProposedTaskChangeData::NONE ? null : $change->roi;

            if ($roi !== $task->roi?->value) {
                $fields[] = $this->fieldChange(TaskChangeField::Roi, $task->roi === null ? null : Str::ucfirst($task->roi->value), $roi === null ? null : Str::ucfirst($roi), $roi);
            }
        }

        if ($change->due_date !== null) {
            $dueDate = $change->due_date === ProposedTaskChangeData::NONE ? null : $change->due_date;

            if ($dueDate !== $task->due_date?->toDateString()) {
                $fields[] = $this->fieldChange(TaskChangeField::DueDate, $task->due_date?->toDateString(), $dueDate, $dueDate);
            }
        }

        if ($change->time_estimate_minutes !== null) {
            $minutes = $change->time_estimate_minutes === 0 ? null : $change->time_estimate_minutes;

            if ($minutes !== $task->time_estimate_minutes) {
                $fields[] = $this->fieldChange(
                    TaskChangeField::TimeEstimate,
                    $this->formatMinutes($task->time_estimate_minutes),
                    $this->formatMinutes($minutes),
                    $minutes,
                );
            }
        }

        if ($change->sprint_points !== null) {
            $points = $change->sprint_points < 0 ? null : $change->sprint_points;

            if ($points !== $task->sprint_points) {
                $fields[] = $this->fieldChange(
                    TaskChangeField::SprintPoints,
                    $task->sprint_points === null ? null : (string) $task->sprint_points,
                    $points === null ? null : (string) $points,
                    $points,
                );
            }
        }

        if ($change->team !== null) {
            $teamKey = $this->nameKey($change->team);
            $team = $teamKey === ProposedTaskChangeData::NONE ? null : ($teams[$teamKey] ?? null);

            if (($team === null ? null : (int) $team->id) !== ($task->team_id === null ? null : (int) $task->team_id)) {
                $fields[] = $this->fieldChange(TaskChangeField::Team, $task->team?->name, $team?->name, $team?->key);
            }
        }

        if ($change->tags !== null) {
            $tagField = $this->tagChangeField($run, $requester, $task, $change->tags);

            if ($tagField !== null) {
                $fields[] = $tagField;
            }
        }

        if ($change->assignee !== null || $change->assignees !== null) {
            $assigneeField = $this->assigneeChangeField($requester, $task, $change, $people);

            if ($assigneeField !== null) {
                $fields[] = $assigneeField;
            }
        }

        if ($change->stakeholders !== null) {
            $stakeholderField = $this->stakeholdersChangeField($task, $change->stakeholders, $people);

            if ($stakeholderField !== null) {
                $fields[] = $stakeholderField;
            }
        }

        if ($change->status !== null) {
            $toStatus = $this->statusOf($task, $change->status, 'changes');

            if ((int) $toStatus->id !== (int) $task->status_id) {
                $fields[] = $this->fieldChange(TaskChangeField::Status, $task->status->name, $toStatus->name, (int) $toStatus->id);
            }
        }

        if ($fields === []) {
            throw ValidationException::withMessages(['changes' => ["Nothing would change on \"{$task->title}\": it already is as proposed."]]);
        }

        return ['task' => $this->taskSnapshot($task), 'fields' => $fields];
    }

    /**
     * @param  int|string|array<array-key, mixed>|null  $value
     * @return array{field: string, from: string|null, to: string|null, value: int|string|array<array-key, mixed>|null}
     */
    private function fieldChange(TaskChangeField $field, ?string $from, ?string $to, int|string|array|null $value): array
    {
        return ['field' => $field->value, 'from' => $from, 'to' => $to, 'value' => $value];
    }

    private function formatMinutes(?int $minutes): ?string
    {
        if ($minutes === null) {
            return null;
        }

        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        if ($hours === 0) {
            return "{$remaining}m";
        }

        return $remaining === 0 ? "{$hours}h" : "{$hours}h {$remaining}m";
    }

    /**
     * @param  array<string, User>  $people
     * @return array{field: string, from: string|null, to: string|null, value: int|string|array<array-key, mixed>|null}|null
     */
    private function assigneeChangeField(User $requester, Task $task, ProposedTaskChangeData $change, array $people): ?array
    {
        $resolved = [];

        if ($change->assignee !== null) {
            $key = $this->nameKey($change->assignee);

            if ($key !== ProposedTaskChangeData::NONE && isset($people[$key])) {
                $resolved[(int) $people[$key]->id] = $people[$key];
            }
        } elseif ($change->assignees !== null) {
            foreach ($change->assignees as $wanted) {
                $key = $this->nameKey($wanted);

                if ($key !== ProposedTaskChangeData::NONE && isset($people[$key])) {
                    $resolved[(int) $people[$key]->id] = $people[$key];
                }
            }
        }

        foreach ($resolved as $user) {
            $this->ensureMayWorkOn($requester, $task, $user);
        }

        $currentIds = array_map('intval', $task->assignees->modelKeys());
        $proposedIds = array_keys($resolved);
        sort($currentIds);
        sort($proposedIds);

        if ($currentIds === $proposedIds) {
            return null;
        }

        $value = match (count($proposedIds)) {
            0 => null,
            1 => $proposedIds[0],
            default => $proposedIds,
        };

        return $this->fieldChange(
            TaskChangeField::Assignee,
            $task->assignees->isEmpty() ? null : $task->assignees->pluck('name')->implode(', '),
            $resolved === [] ? null : implode(', ', array_map(fn (User $user): string => $user->name, array_values($resolved))),
            $value,
        );
    }

    /**
     * @param  list<string>  $wantedNames
     * @param  array<string, User>  $people
     * @return array{field: string, from: string|null, to: string|null, value: int|string|array<array-key, mixed>|null}|null
     */
    private function stakeholdersChangeField(Task $task, array $wantedNames, array $people): ?array
    {
        $resolved = [];

        foreach ($wantedNames as $wanted) {
            $key = $this->nameKey($wanted);

            if ($key !== ProposedTaskChangeData::NONE && isset($people[$key])) {
                $resolved[(int) $people[$key]->id] = $people[$key];
            }
        }

        $currentIds = array_map('intval', $task->stakeholders->modelKeys());
        $proposedIds = array_keys($resolved);
        sort($currentIds);
        sort($proposedIds);

        if ($currentIds === $proposedIds) {
            return null;
        }

        return $this->fieldChange(
            TaskChangeField::Stakeholders,
            $task->stakeholders->isEmpty() ? null : $task->stakeholders->pluck('name')->implode(', '),
            $resolved === [] ? null : implode(', ', array_map(fn (User $user): string => $user->name, array_values($resolved))),
            $proposedIds,
        );
    }

    /**
     * Resolve the proposed tags in the container the run is acting in when the task is placed
     * there (a routine's scope or a project channel/chat), falling back to the container the
     * requester views the task in, by public id or case-insensitive name. Stores the container id
     * with the tag ids so approving syncs tags in the exact same container.
     *
     * @param  list<string>  $wantedTags
     * @return array{field: string, from: string|null, to: string|null, value: int|string|array<array-key, mixed>|null}|null
     *
     * @throws ValidationException when a requested tag doesn't exist in the task's container
     */
    private function tagChangeField(AiRun $run, User $requester, Task $task, array $wantedTags): ?array
    {
        $container = $this->tagContainer($run, $requester, $task);
        $available = Tag::query()
            ->where('stack_id', $container->stack_id)
            ->where(fn ($query) => $query->whereNull('container_id')->orWhere('container_id', $container->id))
            ->orderBy('normalized_name')
            ->get(['id', 'public_id', 'name', 'normalized_name', 'container_id']);

        $resolved = [];

        foreach ($wantedTags as $wanted) {
            $trimmed = trim($wanted);
            $normalized = mb_strtolower($trimmed);
            $match = $available->first(fn (Tag $tag): bool => $tag->public_id === $trimmed)
                ?? $available->first(fn (Tag $tag): bool => $tag->normalized_name === $normalized || mb_strtolower($tag->name) === $normalized);

            if ($match === null) {
                $list = $available->isEmpty()
                    ? 'There are no tags in this project yet.'
                    : 'Available tags: '.$available->pluck('name')->implode(', ').'.';

                throw ValidationException::withMessages(['changes' => ["There is no tag \"{$wanted}\" for \"{$task->title}\". {$list}"]]);
            }

            $resolved[(int) $match->id] = $match;
        }

        $currentTags = $task->tags
            ->filter(fn (Tag $tag): bool => $tag->container_id === null || (int) $tag->container_id === (int) $container->id)
            ->sortBy('normalized_name')
            ->values();
        $proposedTags = collect(array_values($resolved))->sortBy('normalized_name')->values();

        $currentIds = array_map('intval', $currentTags->pluck('id')->all());
        $proposedIds = array_map('intval', $proposedTags->pluck('id')->all());
        sort($currentIds);
        sort($proposedIds);

        if ($currentIds === $proposedIds) {
            return null;
        }

        return $this->fieldChange(
            TaskChangeField::Tags,
            $currentTags->isEmpty() ? null : $currentTags->pluck('name')->implode(', '),
            $proposedTags->isEmpty() ? null : $proposedTags->pluck('name')->implode(', '),
            [
                'container_public_id' => $container->public_id,
                'tag_public_ids' => array_values($proposedTags->pluck('public_id')->map(fn (mixed $id): string => (string) $id)->all()),
            ],
        );
    }

    /**
     * The container whose tag scope applies to this task during this run: prefer the run's own
     * scope or conversation container when the task is placed there and the requester can see it,
     * so secondary-placement channels use their own local tags instead of the main project's.
     */
    private function tagContainer(AiRun $run, User $requester, Task $task): Container
    {
        $preferredId = $run->hasOwnGrant()
            ? $run->scope_container_id
            : $run->conversationContainerId();

        if ($preferredId !== null && $task->isPlacedIn((int) $preferredId)) {
            $preferred = Container::query()->withoutGlobalScope('stack')->find($preferredId);

            if ($preferred !== null && $this->containerViewer->allows($requester, $preferred)) {
                return $preferred;
            }
        }

        return $this->resolveTaskViewContainer->find($task, $requester) ?? $task->container;
    }

    /**
     * Every person or agent named as an assignee or stakeholder in the changes, looked up once per
     * name (`nameKey()`). `none` names no one.
     *
     * @return array<string, User>
     *
     * @throws ValidationException when a name is no one, or more than one person, in the requester's stack
     */
    private function peopleNamed(User $requester, ProposeTaskChangesData $data): array
    {
        $people = [];

        foreach ($data->changes as $change) {
            $names = array_filter([
                $change->assignee,
                ...($change->assignees ?? []),
                ...($change->stakeholders ?? []),
            ], fn (?string $name): bool => $name !== null);

            foreach ($names as $name) {
                $key = $this->nameKey($name);

                if ($key !== ProposedTaskChangeData::NONE) {
                    $people[$key] ??= $this->assignee($requester, $name);
                }
            }
        }

        return $people;
    }

    /**
     * Every team named in the changes, looked up once per key or name in the requester's stack.
     *
     * @return array<string, Team>
     *
     * @throws ValidationException when a team name or key isn't in the requester's stack
     */
    private function teamsNamed(User $requester, ProposeTaskChangesData $data): array
    {
        $wantedKeys = [];

        foreach ($data->changes as $change) {
            if ($change->team === null) {
                continue;
            }

            $key = $this->nameKey($change->team);

            if ($key !== ProposedTaskChangeData::NONE) {
                $wantedKeys[$key] = $change->team;
            }
        }

        if ($wantedKeys === []) {
            return [];
        }

        $stackTeams = Team::query()
            ->where('stack_id', $requester->stack_id)
            ->orderBy('name')
            ->get(['id', 'key', 'name']);

        $resolved = [];

        foreach ($wantedKeys as $key => $raw) {
            $match = $stackTeams->first(fn (Team $team): bool => Str::lower($team->key) === $key)
                ?? $stackTeams->first(fn (Team $team): bool => Str::lower($team->name) === $key);

            if ($match === null) {
                $list = $stackTeams->isEmpty()
                    ? 'There are no teams in this workspace.'
                    : 'Available teams: '.$stackTeams->pluck('name')->implode(', ').'.';

                throw ValidationException::withMessages(['changes' => ["There is no team \"{$raw}\" in this workspace. {$list}"]]);
            }

            $resolved[$key] = $match;
        }

        return $resolved;
    }

    /**
     * An assignee's name or email as it is compared: trimmed and lower case.
     */
    private function nameKey(string $nameOrEmail): string
    {
        return Str::lower(trim($nameOrEmail));
    }

    /**
     * The person or agent in the requester's stack with this email or name.
     *
     * @throws ValidationException when there is no one, or more than one
     */
    private function assignee(User $requester, string $nameOrEmail): User
    {
        $wanted = $this->nameKey($nameOrEmail);
        $matches = User::query()
            ->where('stack_id', $requester->stack_id)
            ->withoutIntegrations()
            ->where(fn ($users) => $users->whereRaw('lower(email) = ?', [$wanted])->orWhereRaw('lower(name) = ?', [$wanted]))
            ->get(['id', 'name', 'email', 'kind']);

        if ($matches->count() !== 1) {
            throw ValidationException::withMessages(['changes' => [$matches->isEmpty()
                ? "No one called \"{$nameOrEmail}\" is in this workspace."
                : "More than one person is called \"{$nameOrEmail}\": use their email."]]);
        }

        return $matches->first();
    }

    /**
     * An agent may work on any task; a person must be a member of the container the requester
     * sees the task in, which approving assigns it in (`ResolveTaskViewContainer`). The error
     * doesn't name the container, which the run may reach only through a placement.
     *
     * @throws ValidationException when a person is not a member there
     */
    private function ensureMayWorkOn(User $requester, Task $task, User $assignee): void
    {
        if ($assignee->kind === UserKind::Human && $this->resolveTaskViewContainer->find($task, $requester)?->users()->whereKey($assignee->id)->exists() !== true) {
            throw ValidationException::withMessages(['changes' => ["{$assignee->name} is not a member of the project or list \"{$task->title}\" is in, so they can't be assigned it."]]);
        }
    }

    /**
     * A status of the task's status set, by key or name.
     *
     * @throws ValidationException under `$errorKey` when there is none
     */
    private function statusOf(Task $task, string $wanted, string $errorKey): Status
    {
        $statuses = $task->container->statusSet->statuses;
        $name = Str::lower(trim($wanted));

        return $statuses->first(fn (Status $status): bool => $status->key === $wanted)
            ?? $statuses->first(fn (Status $status): bool => Str::lower($status->name) === $name)
            ?? throw ValidationException::withMessages([
                $errorKey => ["There is no status \"{$wanted}\" for \"{$task->title}\". Use one of: ".$statuses->pluck('name')->implode(', ').'.'],
            ]);
    }

    /**
     * A comment from the agent on a task the run may write on.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     *
     * @throws ValidationException when the run proposed its share
     * @throws AuthorizationException when the mode is off
     */
    public function comment(AiRun $run, User $requester, User $agentUser, Task $task, CreateTaskCommentData $data, RoutinePermission $mode = RoutinePermission::DoIt): AgentActionResultData
    {
        return $this->actOrPropose($mode, $run, $requester, $agentUser, AgentApprovalKind::AddTaskComment, [
            'task' => $this->taskSnapshot($task),
            'body' => $data->body,
            'parent_public_id' => $data->parent_public_id,
        ], $task);
    }

    /**
     * A message from the agent in a chat or channel the requester is in, or to a person in their
     * stack, from `ResolveMessageRecipient`.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     *
     * @throws ValidationException when the run proposed or sent its share
     * @throws AuthorizationException when the mode is off
     */
    public function message(AiRun $run, User $requester, User $agentUser, Conversation|User $to, string $body, RoutinePermission $mode = RoutinePermission::DoIt): AgentActionResultData
    {
        return $this->actOrPropose($mode, $run, $requester, $agentUser, AgentApprovalKind::SendMessage, [
            'to' => $this->resolveMessageRecipient->toStored($to),
            'body' => $body,
        ]);
    }

    /**
     * A routine for the requester, done by the run's own agent, checked as if they made it
     * themselves (`RoutineProposal::forNew()`). The gateway's mode for it is never Do it
     * (`AiRun::toolMode()`), so it waits for their approval.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     * @param  CreateRoutineData  $data  its settings, with the run's agent
     *
     * @throws ValidationException when it couldn't be made as it is, or the run proposed its share
     * @throws AuthorizationException when the mode is off
     */
    public function routine(AiRun $run, User $requester, User $agentUser, CreateRoutineData $data, RoutinePermission $mode = RoutinePermission::AskFirst): AgentActionResultData
    {
        return $this->actOrPropose($mode, $run, $requester, $agentUser, AgentApprovalKind::CreateRoutine, $this->routineProposal->forNew($requester, $data));
    }

    /**
     * A change to one of the requester's routines that uses the run's agent, checked as the
     * change itself is (`RoutineProposal::forChange()`). The gateway's mode for it is never
     * Do it (`AiRun::toolMode()`), so it waits for their approval.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     * @param  AiRoutine  $routine  one of theirs that uses the run's agent
     * @param  array<string, mixed>  $arguments  the settings to change, for an update
     *
     * @throws ValidationException when the change can't be made, or the run proposed its share
     * @throws AuthorizationException when the mode is off
     */
    public function routineChange(AiRun $run, User $requester, User $agentUser, AiRoutine $routine, RoutineChangeProposal $change, array $arguments, RoutinePermission $mode = RoutinePermission::AskFirst): AgentActionResultData
    {
        return $this->actOrPropose($mode, $run, $requester, $agentUser, AgentApprovalKind::ChangeRoutine, $this->routineProposal->forChange($requester, $routine, $change, $arguments));
    }

    /**
     * An email the agent wrote, for a routine's run allowed the Email action: to recipients within
     * the run's allowed recipients, from a server that can send email. Proposed, it waits as the
     * approval itself; it becomes an email once approved.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     * @param  list<string>  $to  valid addresses
     *
     * @throws ValidationException when this server can't send email, or the run proposed its share
     * @throws AuthorizationException when the mode is off, no routine started the run, or a recipient is outside its allowed recipients
     */
    public function email(AiRun $run, User $requester, User $agentUser, array $to, string $subject, string $body, RoutinePermission $mode = RoutinePermission::Off): AgentActionResultData
    {
        if ($run->routine_id === null) {
            throw new AuthorizationException('Only a routine\'s run may send email.');
        }

        $this->routineMail->ensureAvailable('to', (int) $run->stack_id);
        $this->ensureWithinGrant($run, $to);

        return $this->actOrPropose($mode, $run, $requester, $agentUser, AgentApprovalKind::SendEmail, [
            'to' => $to,
            'subject' => $subject,
            'body' => $body,
        ]);
    }

    /**
     * A Markdown or text file the agent wrote, saved for the requester in a container the run may
     * write in (`RunGatewayContext::canSaveFileIn()`), on a task there, or as a new version of a
     * file there. Proposed, it waits as the approval itself, with the whole text.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     * @param  Task|null  $task  a task placed in the container to show it on
     * @param  ProjectFile|null  $file  a file in the container to add a new version to, instead of a new file
     *
     * @throws ValidationException when the name or text doesn't fit, or the run proposed its share
     * @throws AuthorizationException when the mode is off
     */
    public function saveFile(AiRun $run, User $requester, User $agentUser, Container $container, ?Task $task, ?ProjectFile $file, SaveProjectFileData $data, RoutinePermission $mode = RoutinePermission::AskFirst): AgentActionResultData
    {
        $name = $data->fileName();

        if ($file !== null && ! SaveProjectFileData::isSavableName($file->name)) {
            throw ValidationException::withMessages(['file' => ['You can add versions to Markdown (.md) and text (.txt) files only.']]);
        }

        return $this->actOrPropose($mode, $run, $requester, $agentUser, AgentApprovalKind::SaveProjectFile, [
            'container' => $this->containerSnapshot($container),
            'task' => $task === null ? null : $this->taskSnapshot($task),
            'file' => $file === null ? null : ['id' => (int) $file->id, 'public_id' => $file->public_id, 'name' => $file->name],
            'name' => $file->name ?? $name,
            'content' => $data->content,
        ], $task);
    }

    /**
     * @param  list<string>  $to
     *
     * @throws AuthorizationException naming the recipients the run's allowed recipients leave out
     */
    public function ensureWithinGrant(AiRun $run, array $to): void
    {
        $outside = $run->recipientsOutsideGrant($to);

        if ($outside !== []) {
            throw new AuthorizationException('Your routine may not email '.implode(', ', $outside).'. It may email only: '.implode(', ', $run->allowed_recipients ?? []).'.');
        }
    }

    /**
     * Doing it runs in one transaction, so several tasks are created all or none. What the
     * actions broadcast waits for the commit: kviqi's realtime events dispatch after commit
     * (`ShouldDispatchAfterCommit`), and lane agents start in `DB::afterCommit()`.
     *
     * @param  array<string, mixed>  $action
     * @param  Task|null  $task  the task it acts on, null for a kind that acts on none
     *
     * @throws AuthorizationException when the mode is off, or the requester may not do it
     * @throws ValidationException
     */
    private function actOrPropose(RoutinePermission $mode, AiRun $run, User $requester, User $agentUser, AgentApprovalKind $kind, array $action, ?Task $task = null): AgentActionResultData
    {
        return match ($mode) {
            RoutinePermission::Off => throw new AuthorizationException('This run may not do that.'),
            RoutinePermission::DoIt => new AgentActionResultData(
                status: AgentActionOutcome::Done,
                approval_id: null,
                result: DB::transaction(fn (): string => $this->carryOutAgentAction->handle($requester, $agentUser, $run, $kind, $action, $task)),
            ),
            RoutinePermission::AskFirst => $this->propose($run, $requester, $agentUser, $task, $kind, $action),
        };
    }

    /**
     * Store the approval with its canonical action and hash, and post a short line about it in
     * the conversation the run answers in, or the requester's direct conversation with the agent
     * when it answers in none; the approval card shows the full action. The run row is locked
     * so parallel calls cannot pass the limit.
     *
     * @param  array<string, mixed>  $action
     *
     * @throws ValidationException when the run has already proposed its share
     */
    private function propose(AiRun $run, User $requester, User $agentUser, ?Task $task, AgentApprovalKind $kind, array $action): AgentActionResultData
    {
        $conversation = $this->resolveApprovalConversation->handle($run->conversation_id, $requester, $agentUser);
        $action = $this->canonicalAgentAction->normalize($action);

        $approval = DB::transaction(function () use ($run, $requester, $agentUser, $task, $kind, $action, $conversation): AiApproval {
            AiRun::query()->withoutGlobalScope('stack')->whereKey($run->id)->lockForUpdate()->first(['id']);

            if (AiApproval::query()->where('run_id', $run->id)->count() >= self::MAX_PER_RUN) {
                throw ValidationException::withMessages([
                    'approval' => ['This run has already proposed '.self::MAX_PER_RUN.' changes, which is the most it can propose.'],
                ]);
            }

            $approval = AiApproval::create([
                'public_id' => $this->generateAgentApprovalPublicId->handle(),
                'run_id' => $run->id,
                'requested_by' => $requester->id,
                'agent_id' => $run->agent_id,
                'kind' => $kind,
                'action' => $action,
                'action_hash' => $this->canonicalAgentAction->hash($action),
                'status' => AgentApprovalStatus::Pending,
                'expires_at' => now()->addDays(AiApproval::EXPIRES_AFTER_DAYS),
            ]);

            $this->postConversationMessage->handle(
                $conversation,
                $agentUser,
                $this->describeAgentApproval->proposal($approval, private: $conversation->isDirect()),
                ConversationMessageKind::Approval,
                $task,
                $run,
                $approval,
            );

            return $approval;
        });

        return new AgentActionResultData(
            status: AgentActionOutcome::Pending,
            approval_id: $approval->public_id,
            result: $this->describeAgentApproval->proposal($approval),
        );
    }

    /**
     * @return array{id: int, public_id: string, name: string}
     */
    private function containerSnapshot(Container $container): array
    {
        return ['id' => (int) $container->id, 'public_id' => $container->public_id, 'name' => $container->name];
    }

    /**
     * @return array{id: int, public_id: string, title: string}
     */
    private function taskSnapshot(Task $task): array
    {
        return ['id' => (int) $task->id, 'public_id' => $task->public_id, 'title' => $task->title];
    }
}
