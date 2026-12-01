<?php

namespace App\Actions\Task\Helpers;

use App\Models\Container;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Limits tasks to a set of containers: a task is in the set when its main
 * container or one of its secondary placements is.
 */
class RestrictTasksToContainers
{
    /**
     * @param  Builder<Task>  $query
     * @param  list<int>  $containerIds
     * @return Builder<Task>
     */
    public function query(Builder $query, array $containerIds): Builder
    {
        return $query->where(fn (Builder $inContainers) => $inContainers
            ->whereIn('tasks.container_id', $containerIds)
            ->orWhereHas('secondaryPlacements', fn (Builder $placements) => $placements->whereIn('container_id', $containerIds)));
    }

    /**
     * The container to show a task under: its main container when it is in the set,
     * otherwise the first secondary placement's container in the set, or none. A null
     * set allows every container, so the main container is always used.
     * Expects the relations from `eagerLoads()` to be loaded.
     *
     * @param  list<int>|null  $containerIds
     */
    public function container(Task $task, ?array $containerIds): ?Container
    {
        if ($containerIds === null || in_array((int) $task->container_id, $containerIds, true)) {
            return $task->container;
        }

        return $task->secondaryPlacements
            ->sortBy('id')
            ->first(fn (TaskContainerPlacement $placement): bool => in_array((int) $placement->container_id, $containerIds, true))
            ?->container;
    }

    /**
     * Eager loads `container()` needs: the main container and, for a limited set, the
     * secondary placements in the set with their containers.
     *
     * @param  list<int>|null  $containerIds
     * @param  string  $prefix  relation path to the task, such as `task.`
     * @return array<int|string, Closure|string>
     */
    public function eagerLoads(?array $containerIds, string $prefix = ''): array
    {
        if ($containerIds === null) {
            return ["{$prefix}container"];
        }

        return [
            "{$prefix}container",
            "{$prefix}secondaryPlacements" => fn (Relation $placements) => $placements->whereIn('container_id', $containerIds),
            "{$prefix}secondaryPlacements.container",
        ];
    }
}
