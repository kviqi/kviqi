<?php

namespace App\Actions\Task;

use App\Actions\Container\Helpers\EnsureContainerAcceptsNewTasks;
use App\Actions\Container\Helpers\EnsureContainerNotDoneTaskLimit;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Tag\CopyTaskTagsOnMove;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Data\UpdateTaskData;
use App\Actions\Task\Helpers\AssignTaskUsers;
use App\Actions\Task\Helpers\ResolveAccessibleContainer;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Actions\Task\Helpers\TaskSubtaskHelper;
use App\Actions\Team\Helpers\ResolveTeamByKey;
use App\Actions\User\Helpers\ResolveUsersByEmail;
use App\Models\Container;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use BackedEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Optional;

class UpdateTask
{
    public function __construct(
        private readonly ResolveAccessibleContainer $resolveAccessibleContainer,
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly EnsureContainerAcceptsNewTasks $ensureContainerAcceptsNewTasks,
        private readonly EnsureContainerNotDoneTaskLimit $ensureContainerNotDoneTaskLimit,
        private readonly TaskSubtaskHelper $subtasks,
        private readonly ResolveTeamByKey $resolveTeamByKey,
        private readonly ResolveUsersByEmail $resolveUsersByEmail,
        private readonly AssignTaskUsers $assignTaskUsers,
        private readonly BroadcastStackChange $broadcastStackChange,
        private readonly CopyTaskTagsOnMove $copyTags,
    ) {}

    /**
     * @throws ValidationException when the provided status does not belong to the new container's set
     */
    public function handle(
        Task $task,
        UpdateTaskData $data,
        User $user,
    ): TaskData {
        $task->loadMissing(['status', 'container.statusSet.statuses']);
        $sourceContainer = $task->container;

        $isMovingContainer = ! $data->container_public_id instanceof Optional
            && $data->container_public_id !== $sourceContainer->public_id;
        $targetContainer = $isMovingContainer
            ? $this->resolveAccessibleContainer->handle($user, $data->container_public_id)
            : $sourceContainer;

        if ($isMovingContainer) {
            $this->subtasks->ensureCannotMoveSubtaskMainContainer($task);
            $this->ensureContainerAcceptsNewTasks->handle($targetContainer);
        }

        [$resolvedStatusId, $resolvedSortOrder] = $this->resolveStatusAndSortOrder(
            task: $task,
            targetContainer: $targetContainer,
            requestedStatusKey: $data->status_key instanceof Optional ? null : $data->status_key,
            isMovingContainer: $isMovingContainer,
        );

        if ($isMovingContainer) {
            $targetStatus = $targetContainer->statusSet->statuses->firstWhere('id', $resolvedStatusId);

            if ($targetStatus !== null) {
                $this->ensureContainerNotDoneTaskLimit->handle($targetContainer, $targetStatus, $task);
            }
        }

        $teamId = $data->team_key instanceof Optional
            ? $task->team_id
            : $this->resolveTeamByKey->handle($user, $data->team_key);
        $syncAssignees = ! $data->assignee_emails instanceof Optional;
        $syncStakeholders = ! $data->stakeholder_emails instanceof Optional;
        $assigneeIds = $syncAssignees
            ? $this->resolveUsersByEmail->handle($user, $data->assignee_emails, 'assignee_emails')
            : null;
        $stakeholderIds = $syncStakeholders
            ? $this->resolveUsersByEmail->handle($user, $data->stakeholder_emails, 'stakeholder_emails')
            : null;

        $task = DB::transaction(function () use (
            $user,
            $task,
            $data,
            $targetContainer,
            $resolvedStatusId,
            $resolvedSortOrder,
            $isMovingContainer,
            $teamId,
            $assigneeIds,
            $stakeholderIds,
            $syncAssignees,
            $syncStakeholders,
            $sourceContainer,
        ): Task {
            $updated = $this->applyTaskUpdate(
                user: $user,
                task: $task,
                data: $data,
                containerId: $targetContainer->id,
                statusId: $resolvedStatusId,
                sortOrder: $resolvedSortOrder,
                teamId: $teamId,
                assigneeIds: $assigneeIds,
                stakeholderIds: $stakeholderIds,
                removeSecondaryContainerId: $isMovingContainer ? $targetContainer->id : null,
                syncAssignees: $syncAssignees,
                syncStakeholders: $syncStakeholders,
            );

            if ($isMovingContainer) {
                $this->copyTags->handle($updated, $sourceContainer, $targetContainer);
            }

            if ($isMovingContainer && $updated->isRoot()) {
                $this->subtasks->cascadeContainerMoveToSubtasks($updated, $targetContainer);
            }

            return $updated;
        });

        $this->broadcastStackChange->forUser($user, 'task', $task->public_id);

        return $this->placements->taskData($task->fresh(), $user);
    }

    /**
     * @return array{0: int, 1: int}
     *
     * @throws ValidationException
     */
    private function resolveStatusAndSortOrder(
        Task $task,
        Container $targetContainer,
        ?string $requestedStatusKey,
        bool $isMovingContainer,
    ): array {
        $resolvedStatusId = $this->resolveStatusId(
            task: $task,
            targetContainer: $targetContainer,
            requestedStatusKey: $requestedStatusKey,
            isMovingContainer: $isMovingContainer,
        );

        $isChangingStatus = (int) $resolvedStatusId !== (int) $task->status_id;
        $sortOrder = $isMovingContainer || $isChangingStatus
            ? $this->placements->sortOrderInColumn($task, $targetContainer->id, $resolvedStatusId)
            : $task->sort_order;

        return [$resolvedStatusId, $sortOrder];
    }

    /**
     * @throws ValidationException
     */
    private function resolveStatusId(
        Task $task,
        Container $targetContainer,
        ?string $requestedStatusKey,
        bool $isMovingContainer,
    ): int {
        if ($isMovingContainer) {
            return $this->placements->remapStatusOnContainerMove($task, $targetContainer)->id;
        }

        if ($requestedStatusKey !== null) {
            return $this->placements->requireStatusInContainer($targetContainer, $requestedStatusKey)->id;
        }

        return $task->status_id;
    }

    /**
     * @param  array<int, int>|null  $assigneeIds
     * @param  array<int, int>|null  $stakeholderIds
     */
    private function applyTaskUpdate(
        User $user,
        Task $task,
        UpdateTaskData $data,
        int $containerId,
        int $statusId,
        int $sortOrder,
        ?int $teamId,
        ?array $assigneeIds,
        ?array $stakeholderIds,
        ?int $removeSecondaryContainerId,
        bool $syncAssignees,
        bool $syncStakeholders,
    ): Task {
        $presentFields = collect([
            'type' => $data->type,
            'title' => $data->title,
            'description' => $data->description,
            'due_date' => $data->due_date,
            'time_estimate_minutes' => $data->time_estimate_minutes,
            'sprint_points' => $data->sprint_points,
            'priority' => $data->priority,
            'roi' => $data->roi,
        ])
            ->reject(fn (mixed $value): bool => $value instanceof Optional)
            ->map(fn (mixed $value): mixed => $value instanceof BackedEnum ? $value->value : $value)
            ->all();

        $task->update([
            ...$presentFields,
            'container_id' => $containerId,
            'status_id' => $statusId,
            'team_id' => $teamId,
            'sort_order' => $sortOrder,
        ]);

        if ($syncAssignees) {
            $this->assignTaskUsers->handle($user, $task, $assigneeIds ?? []);
        }

        if ($syncStakeholders) {
            $task->stakeholders()->sync($stakeholderIds ?? []);
        }

        if ($removeSecondaryContainerId !== null) {
            TaskContainerPlacement::where('task_id', $task->id)
                ->where('container_id', $removeSecondaryContainerId)
                ->delete();
        }

        return $task;
    }
}
