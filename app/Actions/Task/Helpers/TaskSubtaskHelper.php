<?php

namespace App\Actions\Task\Helpers;

use App\Actions\AgentLane\Helpers\StartLaneAgents;
use App\Actions\Tag\CopyTaskTagsOnMove;
use App\Enums\TaskActivityEvent;
use App\Models\Container;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskSubtaskHelper
{
    public const int MAX_SUBTASKS_PER_PARENT = 100;

    public function __construct(
        private readonly TaskSecondaryPlacementHelper $placements,
        private readonly CopyTaskTagsOnMove $copyTags,
        private readonly StartLaneAgents $startLaneAgents,
    ) {}

    /**
     * @throws ValidationException
     */
    public function ensureRootTask(Task $task): void
    {
        if ($task->parent_task_id !== null) {
            throw ValidationException::withMessages([
                'task' => ['Subtasks cannot have their own subtasks.'],
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    public function ensureIsSubtask(Task $task): void
    {
        if ($task->parent_task_id === null) {
            throw ValidationException::withMessages([
                'task' => ['This task is not a subtask.'],
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    public function ensureCannotMoveSubtaskMainContainer(Task $task): void
    {
        if ($task->isSubtask()) {
            throw ValidationException::withMessages([
                'container_public_id' => ['Subtasks cannot be moved to a different main container. Promote the subtask or attach it to another container instead.'],
            ]);
        }
    }

    /**
     * @param  int  $adding  how many subtasks are about to be added
     *
     * @throws ValidationException
     */
    public function ensureCanAddSubtask(Task $parent, int $adding = 1): void
    {
        $this->ensureRootTask($parent);

        $count = Task::where('parent_task_id', $parent->id)->count();

        if ($count + $adding > self::MAX_SUBTASKS_PER_PARENT) {
            throw ValidationException::withMessages([
                'task' => ['A task cannot have more than '.self::MAX_SUBTASKS_PER_PARENT.' subtasks.'],
            ]);
        }
    }

    public function nextSubtaskSortOrder(int $parentTaskId): int
    {
        $max = Task::where('parent_task_id', $parentTaskId)->max('sort_order');

        return $max === null ? 0 : (int) $max + 1;
    }

    /**
     * Move all direct subtasks to the target container with status remap.
     */
    public function cascadeContainerMoveToSubtasks(Task $parent, Container $targetContainer): void
    {
        Task::where('parent_task_id', $parent->id)
            ->chunkById(100, function ($subtasks) use ($targetContainer): void {
                foreach ($subtasks as $subtask) {
                    /** @var Task $subtask */
                    $this->moveTaskMainContainer($subtask, $targetContainer);
                }
            });
    }

    /**
     * Set every direct subtask to the given status (same status set).
     */
    public function syncSubtasksToStatus(Task $parent, int $statusId): void
    {
        $parent->loadMissing('status');

        Task::where('parent_task_id', $parent->id)
            ->chunkById(100, function ($subtasks) use ($statusId): void {
                foreach ($subtasks as $subtask) {
                    /** @var Task $subtask */
                    if ((int) $subtask->status_id === $statusId) {
                        continue;
                    }

                    $subtask->update(['status_id' => $statusId]);
                }
            });
    }

    /**
     * Move a single task's main container, dropping any secondary placement it had in
     * the target. The status is remapped to the target's set unless one is given; no agent starts
     * from a remapped status, since nobody chose that lane.
     * Subtasks keep their order within their parent.
     *
     * @throws ValidationException when the target's status set has no compatible status
     */
    public function moveTaskMainContainer(Task $task, Container $targetContainer, ?Status $newStatus = null): void
    {
        $task->loadMissing(['status', 'container.statusSet.statuses']);
        $sourceContainer = $task->container;
        $isRemapped = $newStatus === null;
        $newStatus ??= $this->placements->remapStatusOnContainerMove($task, $targetContainer);
        $sortOrder = $this->placements->sortOrderInColumn($task, $targetContainer->id, $newStatus->id);

        TaskContainerPlacement::where('task_id', $task->id)
            ->where('container_id', $targetContainer->id)
            ->delete();

        $move = fn () => $task->update([
            'container_id' => $targetContainer->id,
            'status_id' => $newStatus->id,
            'sort_order' => $sortOrder,
        ]);
        $isRemapped ? $this->startLaneAgents->withoutStarting($move) : $move();
        $this->copyTags->handle($task, $sourceContainer, $targetContainer);
    }

    public function logSubtaskEvent(Task $task, ?User $actor, TaskActivityEvent $event, ?Task $relatedParent = null): void
    {
        $this->placements->logActivity(
            task: $task,
            actor: $actor,
            event: $event,
            toContainer: $task->container,
            toStatus: $task->status,
        );
    }

    /**
     * Soft-delete all direct subtasks.
     */
    public function cascadeSoftDeleteSubtasks(Task $parent): void
    {
        Task::where('parent_task_id', $parent->id)
            ->chunkById(100, function ($subtasks): void {
                foreach ($subtasks as $subtask) {
                    /** @var Task $subtask */
                    DB::transaction(function () use ($subtask): void {
                        $subtask->secondaryPlacements()->delete();
                        $subtask->delete();
                    });
                }
            });
    }
}
