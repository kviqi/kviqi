<?php

namespace App\Actions\Task;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Enums\TaskActivityEvent;
use App\Models\Container;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DetachTaskFromContainer
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    public function handle(Task $task, Container $container, User $actor): void
    {
        $placement = $this->placements->requireActivePlacement($task, $container);
        $placement->loadMissing(['container', 'status']);

        $this->detachPlacementAtomically($task, $placement, $actor);

        $this->broadcastStackChange->forUser($actor, 'task', $task->public_id);
    }

    private function detachPlacementAtomically(Task $task, TaskContainerPlacement $placement, User $actor): void
    {
        DB::transaction(function () use ($task, $placement, $actor): void {
            $this->placements->logActivity(
                task: $task,
                actor: $actor,
                event: TaskActivityEvent::SecondaryContainerDetached,
                fromContainer: $placement->container,
                fromStatus: $placement->status,
            );

            $placement->delete();
        });
    }
}
