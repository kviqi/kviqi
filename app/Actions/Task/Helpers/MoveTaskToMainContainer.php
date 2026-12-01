<?php

namespace App\Actions\Task\Helpers;

use App\Actions\Container\Helpers\EnsureContainerNotDoneTaskLimit;
use App\Models\Container;
use App\Models\Status;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MoveTaskToMainContainer
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly TaskSubtaskHelper $subtasks,
        private readonly EnsureContainerNotDoneTaskLimit $ensureContainerNotDoneTaskLimit,
    ) {}

    /**
     * Move a task's main container to the target, with its subtasks. The status is
     * remapped to the target's set unless one is given, and the target's active-task
     * limit is checked first.
     *
     * @throws ValidationException when the target is full or has no compatible status
     */
    public function handle(Task $task, Container $targetContainer, ?Status $newStatus = null): void
    {
        DB::transaction(function () use ($task, $targetContainer, $newStatus): void {
            $task->loadMissing(['status', 'container']);
            $targetContainer->loadMissing('statusSet.statuses');

            $newStatus ??= $this->placements->remapStatusOnContainerMove($task, $targetContainer);
            $this->ensureContainerNotDoneTaskLimit->handle($targetContainer, $newStatus, $task);

            $this->subtasks->moveTaskMainContainer($task, $targetContainer, $newStatus);

            if ($task->isRoot()) {
                $this->subtasks->cascadeContainerMoveToSubtasks($task, $targetContainer);
            }
        });
    }
}
