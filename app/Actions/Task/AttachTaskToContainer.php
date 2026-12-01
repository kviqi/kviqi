<?php

namespace App\Actions\Task;

use App\Actions\Container\Helpers\EnsureContainerAcceptsNewTasks;
use App\Actions\Container\Helpers\EnsureContainerNotDoneTaskLimit;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Data\AttachTaskToContainerData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\ResolveAccessibleContainer;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Enums\TaskActivityEvent;
use App\Models\Container;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttachTaskToContainer
{
    public function __construct(
        private readonly ResolveAccessibleContainer $resolveAccessibleContainer,
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly EnsureContainerAcceptsNewTasks $ensureContainerAcceptsNewTasks,
        private readonly EnsureContainerNotDoneTaskLimit $ensureContainerNotDoneTaskLimit,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * @throws ValidationException when the container is not accessible to the actor
     */
    public function handle(Task $task, AttachTaskToContainerData $data, User $actor): TaskData
    {
        $container = $this->resolveAccessibleContainer->handle($actor, $data->container_public_id);

        $this->ensureContainerAcceptsNewTasks->handle($container);

        $this->placements->ensureContainerIsSecondary($task, $container);
        $this->placements->ensureNoActivePlacement($task, $container);

        $status = $this->placements->resolveStatus($container, $data->status_key);
        $this->ensureContainerNotDoneTaskLimit->handle($container, $status);
        $sortOrder = $this->placements->nextPlacementSortOrder($container->id, $status->id);

        $this->attachPlacementAtomically($task, $container, $status->id, $sortOrder, $actor);

        $this->broadcastStackChange->forUser($actor, 'task', $task->public_id);

        return $this->placements->taskData($task, $actor);
    }

    private function attachPlacementAtomically(
        Task $task,
        Container $container,
        int $statusId,
        int $sortOrder,
        User $actor,
    ): void {
        DB::transaction(function () use ($task, $container, $statusId, $sortOrder, $actor): void {
            /** @var TaskContainerPlacement|null $placement */
            $placement = TaskContainerPlacement::withTrashed()
                ->where('task_id', $task->id)
                ->where('container_id', $container->id)
                ->latest('id')
                ->first();

            if ($placement === null) {
                $placement = TaskContainerPlacement::create([
                    'task_id' => $task->id,
                    'container_id' => $container->id,
                    'status_id' => $statusId,
                    'sort_order' => $sortOrder,
                ]);
            } else {
                $placement->restore();
                $placement->update([
                    'status_id' => $statusId,
                    'sort_order' => $sortOrder,
                ]);
            }

            $placement->loadMissing(['container', 'status']);

            $this->placements->logActivity(
                task: $task,
                actor: $actor,
                event: TaskActivityEvent::SecondaryContainerAttached,
                toContainer: $placement->container,
                toStatus: $placement->status,
            );
        });
    }
}
