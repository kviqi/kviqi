<?php

namespace App\Actions\Task;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Data\ReorderTaskSecondaryPlacementData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Enums\TaskActivityEvent;
use App\Models\Container;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReorderTaskSecondaryPlacement
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    public function handle(Task $task, Container $container, ReorderTaskSecondaryPlacementData $data, User $actor): TaskData
    {
        $placement = $this->placements->requireActivePlacement($task, $container);
        $placement->loadMissing(['container', 'status']);

        $targetStatus = $data->status_key === null
            ? $placement->status
            : $this->placements->requireStatusInContainer($container, $data->status_key);

        $this->movePlacementAtomically($task, $placement, $targetStatus, $data, $actor);

        $this->broadcastStackChange->forUser($actor, 'task', $task->public_id);

        return $this->placements->taskData($task, $actor);
    }

    private function movePlacementAtomically(
        Task $task,
        TaskContainerPlacement $placement,
        Status $targetStatus,
        ReorderTaskSecondaryPlacementData $data,
        User $actor,
    ): void {
        DB::transaction(function () use ($task, $placement, $targetStatus, $data, $actor): void {
            $targetPosition = $this->placements->reorderBoardColumn(
                containerId: (int) $placement->container_id,
                statusId: $targetStatus->id,
                movedKind: 'placement',
                movedId: $placement->id,
                position: $data->position,
                afterPublicId: $data->after_public_id,
            );
            $fromStatus = $placement->status;
            $isChangingStatus = (int) $targetStatus->id !== (int) $placement->status_id;

            $placement->forceFill(['sort_order' => $targetPosition])->syncOriginalAttribute('sort_order');

            if ($isChangingStatus) {
                $placement->update(['status_id' => $targetStatus->id]);
                $this->logSecondaryStatusChange($task, $placement, $fromStatus, $actor);
            }
        });
    }

    private function logSecondaryStatusChange(
        Task $task,
        TaskContainerPlacement $placement,
        Status $fromStatus,
        User $actor,
    ): void {
        $placement->refresh()->loadMissing(['container', 'status']);

        $this->placements->logActivity(
            task: $task,
            actor: $actor,
            event: TaskActivityEvent::SecondaryStatusChanged,
            fromContainer: $placement->container,
            toContainer: $placement->container,
            fromStatus: $fromStatus,
            toStatus: $placement->status,
        );
    }
}
