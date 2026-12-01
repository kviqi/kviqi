<?php

namespace App\Actions\Task;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Data\ChangeTaskStatusData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Actions\Task\Helpers\TaskSubtaskHelper;
use App\Enums\TaskActivityEvent;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChangeTaskStatus
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly TaskSubtaskHelper $subtasks,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * @throws ValidationException when the status does not belong to the container's set
     */
    public function handle(Task $task, ChangeTaskStatusData $data, ?User $user = null): TaskData
    {
        $task->loadMissing(['container.statusSet.statuses', 'status']);

        $status = $this->placements->requireStatusInContainer($task->container, $data->status_key);

        $task = DB::transaction(function () use ($task, $status, $data, $user): Task {
            $sortOrder = $this->placements->sortOrderInColumn($task, $task->container_id, $status->id);

            $task->update([
                'status_id' => $status->id,
                'sort_order' => $sortOrder,
            ]);

            if ($data->sync_subtasks && $task->isRoot() && $user !== null) {
                $task->refresh();
                $this->subtasks->syncSubtasksToStatus($task, $status->id);
                $this->placements->logActivity(
                    task: $task,
                    actor: $user,
                    event: TaskActivityEvent::SubtasksStatusSynced,
                    toStatus: $task->status,
                );
            }

            return $task;
        });

        $task->loadMissing('container');
        $this->broadcastStackChange->forStackId((int) $task->container->stack_id, 'task', $task->public_id);

        return $this->placements->taskData($task, $user);
    }
}
