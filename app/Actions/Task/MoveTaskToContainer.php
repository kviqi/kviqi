<?php

namespace App\Actions\Task;

use App\Actions\Container\Helpers\EnsureContainerAcceptsNewTasks;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Data\MoveTaskToContainerData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\MoveTaskToMainContainer;
use App\Actions\Task\Helpers\ResolveAccessibleContainer;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Actions\Task\Helpers\TaskSubtaskHelper;
use App\Models\Task;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class MoveTaskToContainer
{
    public function __construct(
        private readonly ResolveAccessibleContainer $resolveAccessibleContainer,
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly TaskSubtaskHelper $subtasks,
        private readonly EnsureContainerAcceptsNewTasks $ensureContainerAcceptsNewTasks,
        private readonly MoveTaskToMainContainer $moveTaskToMainContainer,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Task $task, MoveTaskToContainerData $data, User $user): TaskData
    {
        $targetContainer = $this->resolveAccessibleContainer->handle($user, $data->container_public_id);

        if ((int) $task->container_id === (int) $targetContainer->id) {
            return $this->placements->taskData($task, $user);
        }

        $this->subtasks->ensureCannotMoveSubtaskMainContainer($task);
        $this->ensureContainerAcceptsNewTasks->handle($targetContainer);

        $this->moveTaskToMainContainer->handle($task, $targetContainer);

        $this->broadcastStackChange->forUser($user, 'task', $task->public_id);

        return $this->placements->taskData($task->fresh(), $user);
    }
}
