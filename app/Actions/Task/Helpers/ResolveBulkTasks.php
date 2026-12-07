<?php

namespace App\Actions\Task\Helpers;

use App\Models\Container;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ResolveBulkTasks
{
    public function __construct(
        private readonly RestrictTasksToContainers $restrictTasksToContainers,
    ) {}

    /**
     * The selected tasks, in the order given, when every one is in the container the person
     * is looking at, as its main container or a secondary placement, and `TaskPolicy` lets the
     * person do `$ability` (`update`, `changeStatus` or `delete`) to it. One task that fails
     * either stops the whole change, so nothing changes. Callers check the person can see the
     * container. The tasks come with what the changes and the policy read, so they don't query
     * it task by task.
     *
     * @param  list<string>  $taskPublicIds
     * @return Collection<int, Task>
     *
     * @throws ValidationException naming the tasks that are not there, or not allowed
     */
    public function handle(User $actor, Container $container, array $taskPublicIds, string $ability): Collection
    {
        $tasksByPublicId = $this->restrictTasksToContainers
            ->query(Task::query(), [(int) $container->id])
            ->with(['container.statusSet.statuses', 'status', 'secondaryPlacements', 'assignees', 'tags'])
            ->whereIn('public_id', $taskPublicIds)
            ->get()
            ->keyBy('public_id');

        $missing = collect($taskPublicIds)
            ->reject(fn (string $publicId): bool => $tasksByPublicId->has($publicId))
            ->values();

        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages([
                'task_public_ids' => ["These tasks aren't in this list: {$missing->implode(', ')}."],
            ]);
        }

        $gate = Gate::forUser($actor);
        $denied = $tasksByPublicId
            ->reject(fn (Task $task): bool => $gate->allows($ability, $task))
            ->keys();

        if ($denied->isNotEmpty()) {
            throw ValidationException::withMessages([
                'task_public_ids' => ["You can't change these tasks: {$denied->implode(', ')}."],
            ]);
        }

        return collect($taskPublicIds)
            ->map(fn (string $publicId): Task => $tasksByPublicId->get($publicId))
            ->values();
    }

    /**
     * Whether the task's parent is selected too, so the task goes along with it (a move or
     * delete of the parent takes its subtasks) instead of on its own.
     *
     * @param  Collection<int, Task>  $selected
     */
    public function isUnderSelectedParent(Task $task, Collection $selected): bool
    {
        return $task->parent_task_id !== null
            && $selected->contains(fn (Task $other): bool => (int) $other->id === (int) $task->parent_task_id);
    }
}
