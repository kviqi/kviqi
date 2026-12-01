<?php

namespace App\Actions\Task;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Task\Data\MoveSubtaskToParentData;
use App\Actions\Task\Data\TaskData;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Actions\Task\Helpers\TaskSubtaskHelper;
use App\Enums\TaskActivityEvent;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MoveSubtaskToParent
{
    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly TaskSubtaskHelper $subtasks,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Task $subtask, MoveSubtaskToParentData $data, User $user): TaskData
    {
        $this->subtasks->ensureIsSubtask($subtask);

        if ($subtask->public_id === $data->parent_task_public_id) {
            throw ValidationException::withMessages([
                'parent_task_public_id' => ['A subtask cannot be its own parent.'],
            ]);
        }

        /** @var Task|null $newParent */
        $newParent = Task::where('public_id', $data->parent_task_public_id)->first();

        if ($newParent === null) {
            throw ValidationException::withMessages([
                'parent_task_public_id' => ['The selected parent task is invalid.'],
            ]);
        }

        $this->subtasks->ensureRootTask($newParent);

        if (! $user->can('view', $newParent)) {
            throw new AuthorizationException('You cannot view the target parent task.');
        }

        $this->subtasks->ensureCanAddSubtask($newParent);

        if ((int) $newParent->container_id !== (int) $subtask->container_id) {
            throw ValidationException::withMessages([
                'parent_task_public_id' => ['The parent task must be in the same container as the subtask.'],
            ]);
        }

        DB::transaction(function () use ($subtask, $newParent): void {
            $sortOrder = $this->subtasks->nextSubtaskSortOrder($newParent->id);

            $subtask->update([
                'parent_task_id' => $newParent->id,
                'sort_order' => $sortOrder,
            ]);
        });

        $subtask->refresh();
        $this->subtasks->logSubtaskEvent($subtask, $user, TaskActivityEvent::SubtaskReparented, $newParent);

        $this->broadcastStackChange->forUser($user, 'task', $subtask->public_id);

        return $this->placements->taskData($subtask, $user);
    }
}
