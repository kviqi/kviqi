<?php

namespace App\Actions\AgentApproval\Helpers;

use App\Actions\AgentApproval\Data\SaveProjectFileData;
use App\Actions\AgentConnection\Helpers\CallOutsideTool;
use App\Actions\Conversation\Data\SendAgentMessageData;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Conversation\Helpers\ResolveMessageRecipient;
use App\Actions\Conversation\SendAgentMessage;
use App\Actions\ProjectFile\UploadProjectFile;
use App\Actions\ProjectFile\UploadProjectFileVersion;
use App\Actions\Routine\Helpers\CarryOutRoutineProposal;
use App\Actions\Routine\Helpers\RecordRoutineEmail;
use App\Actions\Tag\Data\SyncTaskTagsData;
use App\Actions\Tag\SyncTaskTags;
use App\Actions\Task\ChangeTaskStatus;
use App\Actions\Task\ChangeTaskType;
use App\Actions\Task\CreateSubtask;
use App\Actions\Task\CreateTask;
use App\Actions\Task\Data\ChangeTaskStatusData;
use App\Actions\Task\Data\ChangeTaskTypeData;
use App\Actions\Task\Data\CreateSubtaskData;
use App\Actions\Task\Data\CreateTaskData;
use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\Data\UpdateTaskData;
use App\Actions\Task\Helpers\ResolveAccessibleContainer;
use App\Actions\Task\Helpers\ResolveTaskViewContainer;
use App\Actions\Task\SyncTaskAssignees;
use App\Actions\Task\UpdateTask;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Enums\AgentApprovalKind;
use App\Enums\ConversationMessageKind;
use App\Enums\RoutineEmailSource;
use App\Enums\RoutinePermission;
use App\Enums\TaskChangeField;
use App\Enums\TaskType;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ProjectFile;
use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Does an agent's action, as the person its run works for and with their permissions now,
 * through the same actions people use: when they approve it, or straight away for a run allowed
 * to do it. What the agent wrote (a comment, a message) is posted as the agent, and an email
 * goes from kviqi with the person as Reply-To.
 */
class CarryOutAgentAction
{
    public function __construct(
        private readonly CreateSubtask $createSubtask,
        private readonly CreateTask $createTask,
        private readonly ChangeTaskStatus $changeTaskStatus,
        private readonly CreateTaskComment $createTaskComment,
        private readonly SendAgentMessage $sendAgentMessage,
        private readonly ResolveMessageRecipient $resolveMessageRecipient,
        private readonly ResolveAccessibleContainer $resolveAccessibleContainer,
        private readonly BroadcastConversationChange $broadcastConversationChange,
        private readonly RecordRoutineEmail $recordRoutineEmail,
        private readonly CarryOutRoutineProposal $carryOutRoutineProposal,
        private readonly UploadProjectFile $uploadProjectFile,
        private readonly UploadProjectFileVersion $uploadProjectFileVersion,
        private readonly Gate $gate,
        private readonly CallOutsideTool $callOutsideTool,
        private readonly UpdateTask $updateTask,
        private readonly ChangeTaskType $changeTaskType,
        private readonly SyncTaskAssignees $syncTaskAssignees,
        private readonly SyncTaskTags $syncTaskTags,
        private readonly ResolveTaskViewContainer $resolveTaskViewContainer,
    ) {}

    /**
     * @param  User  $actor  the person the run works for
     * @param  array<string, mixed>  $action  as `ProposeAgentAction` builds it
     * @param  Task|null  $task  the task it acts on, null when gone or for a kind that acts on none
     * @param  AiApproval|null  $approval  when approving: created tasks link to its message, and it keeps their ids
     * @return string what was done, in words
     *
     * @throws AuthorizationException when the actor may no longer do it
     * @throws ValidationException when it no longer fits the task or container
     */
    public function handle(User $actor, User $agentUser, AiRun $run, AgentApprovalKind $kind, array $action, ?Task $task, ?AiApproval $approval = null): string
    {
        if ($approval !== null) {
            $run = $run->withCurrentGrant();

            $gatewayTool = $kind->gatewayTool();

            if ($gatewayTool !== null && $run->toolMode($gatewayTool) === RoutinePermission::Off) {
                throw new AuthorizationException('This is no longer allowed for the agent\'s run.');
            }
        }

        return match ($kind) {
            AgentApprovalKind::CreateSubtasks => $this->createSubtasks($actor, $this->existingTask($task), $action['subtasks']),
            AgentApprovalKind::ChangeTaskStatus => $this->changeStatus($actor, $this->existingTask($task), (int) $action['to_status']['id']),
            AgentApprovalKind::UpdateTasks => $this->updateTasks($actor, $action['changes']),
            AgentApprovalKind::CreateTasks => $this->createTasks($actor, (string) $action['container']['public_id'], $action['tasks'], $approval),
            AgentApprovalKind::AddTaskComment => $this->addComment($actor, $agentUser, $this->existingTask($task), $action),
            AgentApprovalKind::SendMessage => $this->sendMessage($actor, $agentUser, $run, $action),
            AgentApprovalKind::SendEmail => $this->sendEmail($run, $action, $approval),
            AgentApprovalKind::CreateRoutine => $this->carryOutRoutineProposal->create($actor, $run, $action),
            AgentApprovalKind::ChangeRoutine => $this->carryOutRoutineProposal->change($actor, $run, $action),
            AgentApprovalKind::SaveProjectFile => $this->saveFile($actor, $agentUser, $run, $action, $task, isApproving: $approval !== null),
            AgentApprovalKind::OutsideTool => $this->callOutsideTool->handle($run, $action),
        };
    }

    /**
     * @throws ValidationException when the task the action is on is gone
     */
    private function existingTask(?Task $task): Task
    {
        return $task ?? throw ValidationException::withMessages(['approval' => ['The task no longer exists.']]);
    }

    /**
     * @param  list<array{title: string, description: string|null}>  $subtasks
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    private function createSubtasks(User $actor, Task $task, array $subtasks): string
    {
        if (! $this->gate->forUser($actor)->allows('update', $task)) {
            throw new AuthorizationException("You can no longer add subtasks to \"{$task->title}\".");
        }

        foreach ($subtasks as $subtask) {
            $this->createSubtask->handle($task, $actor, CreateSubtaskData::validateAndCreate([
                'type' => TaskType::Task->value,
                'title' => $subtask['title'],
                'description' => $subtask['description'],
            ]));
        }

        $count = count($subtasks);

        return "Created {$count} ".Str::plural('subtask', $count)." on \"{$task->title}\"";
    }

    /**
     * Create every task in the container as the actor, through `CreateTask`, which checks again
     * that they can add tasks there. When approving, each links back to the approval's message,
     * so the tasks show in the chat they were proposed in, and everyone in it is told to refresh
     * its "Tasks from this chat" once the decision commits; the created public ids are set on
     * the approval, which saves them with the decision.
     *
     * @param  array<int, array{title: string, description?: string|null}>  $tasks
     *
     * @throws AuthorizationException when the actor can no longer see the container
     * @throws ValidationException when a task does not fit the container, such as an ended sprint
     */
    private function createTasks(User $actor, string $containerPublicId, array $tasks, ?AiApproval $approval): string
    {
        try {
            $this->resolveAccessibleContainer->handle($actor, $containerPublicId, with: []);
        } catch (ValidationException) {
            throw new AuthorizationException('You can no longer add tasks to that container.');
        }

        $sourceMessage = $approval === null ? null : ConversationMessage::query()
            ->where('approval_id', $approval->id)
            ->where('kind', ConversationMessageKind::Approval->value)
            ->first(['id', 'conversation_id']);

        $createdPublicIds = [];

        foreach ($tasks as $task) {
            $createdPublicIds[] = $this->createTask->handle($actor, CreateTaskData::validateAndCreate([
                'container_public_id' => $containerPublicId,
                'type' => TaskType::Task->value,
                'title' => $task['title'],
                'description' => $task['description'] ?? null,
            ]), $sourceMessage?->id)->public_id;
        }

        if ($approval !== null) {
            $approval->created_task_public_ids = $createdPublicIds;
        }

        $conversation = $sourceMessage !== null
            ? Conversation::query()->withoutGlobalScope('stack')->find($sourceMessage->conversation_id)
            : null;

        if ($conversation !== null) {
            $this->broadcastConversationChange->handle($conversation, BroadcastConversationChange::TASKS);
        }

        $count = count($createdPublicIds);

        return "Created {$count} ".Str::plural('task', $count);
    }

    /**
     * `ChangeTaskStatus` checks that the status is in the set of the task's container.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    private function changeStatus(User $actor, Task $task, int $statusId): string
    {
        if (! $this->gate->forUser($actor)->allows('changeStatus', $task)) {
            throw new AuthorizationException("You can no longer change the status of \"{$task->title}\".");
        }

        $status = Status::query()->whereKey($statusId)->first();
        $notAStatusOfTheTask = ValidationException::withMessages([
            'approval' => ["That status is no longer one of \"{$task->title}\"'s statuses."],
        ]);

        if ($status === null) {
            throw $notAStatusOfTheTask;
        }

        try {
            $this->changeTaskStatus->handle($task, ChangeTaskStatusData::from(['status_key' => $status->key]), $actor);
        } catch (ValidationException $exception) {
            throw array_key_exists('status_key', $exception->errors()) ? $notAStatusOfTheTask : $exception;
        }

        return "Moved \"{$task->title}\" to {$status->name}";
    }

    /**
     * Apply each task's changes through the actions people use: the type (`ChangeTaskType`), the
     * task details (`UpdateTask`), the tags (`SyncTaskTags`), the assignees (`SyncTaskAssignees`)
     * and the status last (`ChangeTaskStatus`), each checked against what the actor may do now.
     * The caller's transaction makes it all or nothing.
     *
     * @param  list<array{task: array{id: int, title: string}, fields: list<array{field: string, value: int|string|array<array-key, mixed>|null}>}>  $changes
     *
     * @throws AuthorizationException when the actor may no longer change one of the tasks
     * @throws ValidationException when a task is gone, or a change no longer fits it
     */
    private function updateTasks(User $actor, array $changes): string
    {
        $tasks = Task::query()
            ->whereKey(array_map(fn (array $entry): int => (int) $entry['task']['id'], $changes))
            ->get()
            ->keyBy('id');

        foreach ($changes as $entry) {
            $task = $tasks->get((int) $entry['task']['id'])
                ?? throw ValidationException::withMessages(['approval' => ["\"{$entry['task']['title']}\" no longer exists."]]);
            $values = collect($entry['fields'])->mapWithKeys(fn (array $field): array => [$field['field'] => $field['value']]);
            $updatesDetails = $values->keys()->contains(fn (string $field): bool => $field !== TaskChangeField::Status->value);

            if ($updatesDetails && ! $this->gate->forUser($actor)->allows('update', $task)) {
                throw new AuthorizationException("You can no longer change \"{$task->title}\".");
            }

            if ($values->has(TaskChangeField::Type->value)) {
                $this->changeTaskType->handle($task, ChangeTaskTypeData::validateAndCreate(['type' => $values[TaskChangeField::Type->value]]), $actor);
            }

            $details = $values->only([
                TaskChangeField::Title->value,
                TaskChangeField::Description->value,
                TaskChangeField::Priority->value,
                TaskChangeField::Roi->value,
                TaskChangeField::DueDate->value,
                TaskChangeField::TimeEstimate->value,
                TaskChangeField::SprintPoints->value,
            ])->all();

            if ($values->has(TaskChangeField::Team->value)) {
                $details['team_key'] = $values[TaskChangeField::Team->value];
            }

            if ($values->has(TaskChangeField::Stakeholders->value)) {
                $details['stakeholder_emails'] = $this->userEmails(
                    $task,
                    (array) $values[TaskChangeField::Stakeholders->value],
                    'A stakeholder for',
                );
            }

            if ($details !== []) {
                $this->updateTask->handle($task, UpdateTaskData::validateAndCreate($details), $actor);
            }

            if ($values->has(TaskChangeField::Tags->value)) {
                $this->syncTags($actor, $task, (array) $values[TaskChangeField::Tags->value]);
            }

            if ($values->has(TaskChangeField::Assignee->value)) {
                $this->assign($actor, $task, $values[TaskChangeField::Assignee->value]);
            }

            if ($values->has(TaskChangeField::Status->value)) {
                $this->changeStatus($actor, $task->refresh(), (int) $values[TaskChangeField::Status->value]);
            }
        }

        $count = count($changes);

        return $count === 1 ? "Changed \"{$changes[0]['task']['title']}\"" : "Changed {$count} tasks";
    }

    /**
     * Sync the task's tags in the container stored with the proposal (falling back to the
     * container the actor views the task in for older stored approvals).
     *
     * @param  array<array-key, mixed>  $stored
     *
     * @throws AuthorizationException when the actor can no longer see the task's container
     * @throws ValidationException when a tag is no longer available in the container
     */
    private function syncTags(User $actor, Task $task, array $stored): void
    {
        if (isset($stored['container_public_id']) && is_string($stored['container_public_id'])) {
            $containerPublicId = $stored['container_public_id'];
            $tagPublicIds = is_array($stored['tag_public_ids'] ?? null) ? $stored['tag_public_ids'] : [];
        } else {
            $container = $this->resolveTaskViewContainer->find($task, $actor)
                ?? throw new AuthorizationException("You can no longer change \"{$task->title}\".");
            $containerPublicId = $container->public_id;
            $tagPublicIds = $stored;
        }

        $this->syncTaskTags->handle($task, SyncTaskTagsData::validateAndCreate([
            'container_public_id' => $containerPublicId,
            'tag_public_ids' => array_values(array_map('strval', $tagPublicIds)),
        ]), $actor);
    }

    /**
     * Set the task's assignees (one, several, or nobody) in the container the actor sees the task
     * in: its main one, or else a placement (`ResolveTaskViewContainer`).
     *
     * @throws ValidationException when someone left the workspace, or may not be assigned it
     */
    private function assign(User $actor, Task $task, mixed $userIds): void
    {
        $ids = match (true) {
            $userIds === null => [],
            is_array($userIds) => $userIds,
            default => [$userIds],
        };

        $emails = $this->userEmails($task, $ids, 'The person to assign to');

        $this->syncTaskAssignees->handle($task, SyncTaskAssigneesData::validateAndCreate([
            'container_public_id' => $this->resolveTaskViewContainer->find($task, $actor)->public_id
                ?? throw new AuthorizationException("You can no longer change \"{$task->title}\"."),
            'assignee_emails' => $emails,
        ]), $actor);
    }

    /**
     * Resolve stored user ids to their current emails, failing if anyone left the workspace.
     *
     * @param  array<int, mixed>  $ids
     * @return list<string>
     *
     * @throws ValidationException
     */
    private function userEmails(Task $task, array $ids, string $subject): array
    {
        $intIds = array_values(array_unique(array_map('intval', $ids)));

        if ($intIds === []) {
            return [];
        }

        $found = User::query()->whereKey($intIds)->pluck('email', 'id');

        if ($found->count() !== count($intIds)) {
            throw ValidationException::withMessages(['approval' => ["{$subject} \"{$task->title}\" is no longer in this workspace."]]);
        }

        return array_map(fn (int $id): string => (string) $found[$id], $intIds);
    }

    /**
     * Post the comment as the agent, while the actor can still see the task.
     *
     * @param  array<string, mixed>  $action
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    private function addComment(User $actor, User $agentUser, Task $task, array $action): string
    {
        if (! $this->gate->forUser($actor)->allows('view', $task)) {
            throw new AuthorizationException("You can no longer see \"{$task->title}\".");
        }

        $comment = $this->createTaskComment->handle($agentUser, $task, CreateTaskCommentData::validateAndCreate([
            'body' => $action['body'],
            'parent_public_id' => $action['parent_public_id'] ?? null,
        ]));

        return "Commented on \"{$task->title}\" (comment {$comment->public_id})";
    }

    /**
     * Send the message as the agent: in the chat while the actor is still in it, or to the
     * person while they are still in the actor's stack, within the run's message limit.
     *
     * @param  array<string, mixed>  $action
     *
     * @throws AuthorizationException
     * @throws ValidationException when the run has already sent its share of messages
     */
    private function sendMessage(User $actor, User $agentUser, AiRun $run, array $action): string
    {
        $to = $this->resolveMessageRecipient->fromStored($actor, (array) $action['to']);

        $this->sendAgentMessage->in(
            $this->resolveMessageRecipient->conversationFor($to, $agentUser),
            $run,
            $agentUser,
            SendAgentMessageData::validateAndCreate(['body' => $action['body']]),
            null,
        );

        return 'Sent a message to '.$action['to']['name'];
    }

    /**
     * Send the email, checked again against the run's allowed recipients as they are now
     * (`handle()` has checked the routine still allows email): approving one to a recipient its
     * allowed recipients now leave out sends nothing. It is queued on the `ai` queue, linked to the approval it was sent on.
     *
     * @param  array<string, mixed>  $action
     *
     * @throws AuthorizationException when the run's grant no longer allows it
     */
    private function sendEmail(AiRun $run, array $action, ?AiApproval $approval): string
    {
        $to = array_values(array_map('strval', (array) $action['to']));

        $outside = $run->recipientsOutsideGrant($to);

        if ($outside !== []) {
            throw new AuthorizationException('The routine may no longer email '.implode(', ', $outside).'.');
        }

        $this->recordRoutineEmail->handle($run, RoutineEmailSource::SendEmail, $to, (string) $action['subject'], (string) $action['body'], $approval?->id);

        return 'Emailed '.implode(', ', $to);
    }

    /**
     * Save the file as the agent, for the actor. Approving checks the place again, as things are
     * now: the run may still write in the container (`AiRun::writableContainerIds()`, from its
     * routine's scope as it is now), the actor still sees it, and a new version still goes to a
     * Markdown or text file that is still there. Done straight away, the gateway has just checked.
     *
     * @param  array<string, mixed>  $action
     *
     * @throws AuthorizationException when the run or the actor may no longer save there
     * @throws ValidationException when the container or the file is gone, or no longer takes it
     */
    private function saveFile(User $actor, User $agentUser, AiRun $run, array $action, ?Task $task, bool $isApproving): string
    {
        $container = Container::query()->withoutGlobalScope('stack')->find((int) ($action['container']['id'] ?? 0))
            ?? throw ValidationException::withMessages(['approval' => ['The project no longer exists.']]);

        if ($isApproving && (! in_array((int) $container->id, $run->writableContainerIds(), true) || ! $this->gate->forUser($actor)->allows('view', $container))) {
            throw new AuthorizationException("You can no longer save files in {$container->name}.");
        }

        $contents = (string) $action['content'];

        if (isset($action['file']['id'])) {
            $file = ProjectFile::query()->withoutGlobalScope('stack')->where('container_id', $container->id)->find((int) $action['file']['id']);

            if ($file === null || ! SaveProjectFileData::isSavableName($file->name)) {
                throw ValidationException::withMessages(['approval' => ['The file to add a version to is gone, or is no longer a Markdown or text file.']]);
            }

            $this->uploadProjectFileVersion->handle($agentUser, $file, $contents);

            return "Saved a new version of \"{$file->name}\" (file {$file->public_id})";
        }

        $file = $this->uploadProjectFile->forAgent($agentUser, $actor, $container, $task?->isPlacedIn((int) $container->id) ? $task : null, $contents, (string) $action['name']);

        return "Saved \"{$file->name}\" to {$container->name} (file {$file->public_id})";
    }
}
