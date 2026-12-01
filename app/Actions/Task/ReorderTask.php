<?php

namespace App\Actions\Task;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Data\ReorderTaskData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReorderTask
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * @throws ValidationException when the target status is not in the container's set
     */
    public function handle(Task $task, ReorderTaskData $data, ?User $user = null): TaskData
    {
        $task->loadMissing(['container.statusSet.statuses', 'status']);

        $targetStatusId = $this->resolveTargetStatusId($task, $data);
        $this->reorderAtomically($task, $targetStatusId, $data);

        $this->broadcastStackChange->forStackId((int) $task->container->stack_id, 'task', $task->public_id);

        return $this->placements->taskData($task, $user);
    }

    /**
     * @throws ValidationException
     */
    private function resolveTargetStatusId(Task $task, ReorderTaskData $data): int
    {
        if ($data->status_key === null) {
            return $task->status_id;
        }

        $status = $this->placements->requireStatusInContainer($task->container, $data->status_key);

        if ($status->id === $task->status_id) {
            return $task->status_id;
        }

        return $status->id;
    }

    /**
     * Subtasks keep their own order within their parent, so a board drop only changes their status.
     */
    private function reorderAtomically(Task $task, int $targetStatusId, ReorderTaskData $data): void
    {
        DB::transaction(function () use ($task, $targetStatusId, $data): void {
            if ($task->isSubtask()) {
                if ($targetStatusId !== (int) $task->status_id) {
                    $task->update(['status_id' => $targetStatusId]);
                }

                return;
            }

            $sortOrder = $this->placements->reorderBoardColumn(
                containerId: (int) $task->container_id,
                statusId: $targetStatusId,
                movedKind: 'task',
                movedId: $task->id,
                position: $data->position,
                afterPublicId: $data->after_public_id,
            );

            $task->forceFill(['sort_order' => $sortOrder])->syncOriginalAttribute('sort_order');

            if ($targetStatusId !== (int) $task->status_id) {
                $task->update(['status_id' => $targetStatusId]);
            }
        });
    }
}
