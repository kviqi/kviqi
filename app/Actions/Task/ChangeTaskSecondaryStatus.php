<?php

namespace App\Actions\Task;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Data\ChangeTaskSecondaryStatusData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Enums\TaskActivityEvent;
use App\Models\Container;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChangeTaskSecondaryStatus
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    public function handle(Task $task, Container $container, ChangeTaskSecondaryStatusData $data, User $actor): TaskData
    {
        $placement = $this->placements->requireActivePlacement($task, $container);
        $placement->loadMissing(['container', 'status']);

        $status = $this->placements->requireStatusInContainer($container, $data->status_key);
        $sortOrder = $this->placements->nextPlacementSortOrder($container->id, $status->id, $placement->id);

        $this->changeStatusAtomically($task, $placement, $status, $sortOrder, $actor);

        $this->broadcastStackChange->forUser($actor, 'task', $task->public_id);

        return $this->placements->taskData($task, $actor);
    }

    private function changeStatusAtomically(
        Task $task,
        TaskContainerPlacement $placement,
        Status $status,
        int $sortOrder,
        User $actor,
    ): void {
        DB::transaction(function () use ($task, $placement, $status, $sortOrder, $actor): void {
            $fromStatus = $placement->status;
            $isChangingStatus = (int) $status->id !== (int) $placement->status_id;

            $placement->update([
                'status_id' => $status->id,
                'sort_order' => $sortOrder,
            ]);

            if ($isChangingStatus) {
                $this->placements->logActivity(
                    task: $task,
                    actor: $actor,
                    event: TaskActivityEvent::SecondaryStatusChanged,
                    fromContainer: $placement->container,
                    toContainer: $placement->container,
                    fromStatus: $fromStatus,
                    toStatus: $status,
                );
            }
        });
    }
}
