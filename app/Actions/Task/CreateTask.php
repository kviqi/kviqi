<?php

namespace App\Actions\Task;

use App\Actions\Container\Helpers\EnsureContainerAcceptsNewTasks;
use App\Actions\Container\Helpers\EnsureContainerNotDoneTaskLimit;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Tag\Helpers\ResolveTagIds;
use App\Actions\Task\Data\CreateTaskData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\AssignTaskUsers;
use App\Actions\Task\Helpers\GenerateTaskPublicId;
use App\Actions\Task\Helpers\ResolveAccessibleContainer;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Actions\Team\Helpers\ResolveTeamByKey;
use App\Actions\User\Helpers\ResolveUsersByEmail;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateTask
{
    public function __construct(
        private readonly ResolveAccessibleContainer $resolveAccessibleContainer,
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly GenerateTaskPublicId $generateTaskPublicId,
        private readonly EnsureContainerAcceptsNewTasks $ensureContainerAcceptsNewTasks,
        private readonly EnsureContainerNotDoneTaskLimit $ensureContainerNotDoneTaskLimit,
        private readonly ResolveTeamByKey $resolveTeamByKey,
        private readonly ResolveUsersByEmail $resolveUsersByEmail,
        private readonly AssignTaskUsers $assignTaskUsers,
        private readonly BroadcastStackChange $broadcastStackChange,
        private readonly ResolveTagIds $resolveTagIds,
    ) {}

    /**
     * Create a task inside a container.
     *
     * @param  int|null  $sourceMessageId  the chat message it is made from, which the caller checked the user may see
     *
     * @throws ValidationException when the container is inaccessible or status is invalid
     */
    public function handle(User $user, CreateTaskData $data, ?int $sourceMessageId = null): TaskData
    {
        $container = $this->resolveAccessibleContainer->handle($user, $data->container_public_id);

        $this->ensureContainerAcceptsNewTasks->handle($container);

        $status = $this->placements->resolveStatus($container, $data->status_key);
        $this->ensureContainerNotDoneTaskLimit->handle($container, $status);
        $sortOrder = $this->placements->nextMainTaskSortOrder($container->id, $status->id);

        $assigneeIds = $this->resolveUsersByEmail->handle($user, $data->assignee_emails, 'assignee_emails');
        $stakeholderIds = $this->resolveUsersByEmail->handle($user, $data->stakeholder_emails, 'stakeholder_emails');
        $tagIds = $this->resolveTagIds->handle($container, $data->tag_public_ids ?? []);

        $task = $this->createTaskAtomically($user, $data, $container->id, $status->id, $sortOrder, $assigneeIds, $stakeholderIds, $tagIds, $sourceMessageId);

        $this->broadcastStackChange->forUser($user, 'task', $task->public_id);

        return $this->placements->taskData($task, $user, withSourceMessage: $sourceMessageId !== null);
    }

    /**
     * @param  array<int, int>|null  $assigneeIds
     * @param  array<int, int>|null  $stakeholderIds
     * @param  list<int>  $tagIds
     */
    private function createTaskAtomically(
        User $user,
        CreateTaskData $data,
        int $containerId,
        int $statusId,
        int $sortOrder,
        ?array $assigneeIds,
        ?array $stakeholderIds,
        array $tagIds,
        ?int $sourceMessageId,
    ): Task {
        $teamId = $this->resolveTeamByKey->handle($user, $data->team_key);

        return DB::transaction(function () use ($user, $data, $containerId, $statusId, $sortOrder, $teamId, $assigneeIds, $stakeholderIds, $tagIds, $sourceMessageId): Task {
            /** @var Task $task */
            $task = Task::create([
                'public_id' => $this->generateTaskPublicId->handle(),
                'container_id' => $containerId,
                'source_message_id' => $sourceMessageId,
                'status_id' => $statusId,
                'team_id' => $teamId,
                'type' => $data->type->value,
                'title' => $data->title,
                'description' => $data->description,
                'due_date' => $data->due_date,
                'time_estimate_minutes' => $data->time_estimate_minutes,
                'sprint_points' => $data->sprint_points,
                'priority' => $data->priority?->value,
                'roi' => $data->roi?->value,
                'sort_order' => $sortOrder,
            ]);

            if ($assigneeIds !== null) {
                $this->assignTaskUsers->handle($user, $task, $assigneeIds);
            }

            if ($stakeholderIds !== null) {
                $task->stakeholders()->sync($stakeholderIds);
            }

            $task->tags()->sync($tagIds);

            return $task;
        });
    }
}
