<?php

namespace App\Actions\Task\Helpers;

use App\Actions\Task\Data\TaskData;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Task payloads for a caller limited to a set of containers, such as an agent run.
 * Nothing outside the set is named: secondary placements, tags and the parent task
 * outside it are left out, and so is the main container. People get the full
 * payload from `GetTask` and `ListSubtasks` through the web and API.
 */
class TaskPayloadWithinContainers
{
    public function __construct(
        private readonly RestrictTasksToContainers $restrictTasksToContainers,
    ) {}

    /**
     * @param  Collection<int, Task>  $tasks
     * @param  list<int>  $containerIds
     * @return list<array<string, mixed>>
     */
    public function handle(Collection $tasks, array $containerIds): array
    {
        $reachableTaskIds = $this->restrictTasksToContainers->query(Task::query(), $containerIds)->select('tasks.id');

        $tasks->load([
            ...TaskSecondaryPlacementHelper::taskPayloadRelations(),
            ...$this->restrictTasksToContainers->eagerLoads($containerIds),
            'parent' => fn (Relation $parent) => $parent->whereIn('tasks.id', $reachableTaskIds),
        ])->loadCount('subtasks');

        return array_values($tasks->map(function (Task $task) use ($containerIds): array {
            $payload = TaskData::fromModel($task, $containerIds)->toArray();

            if (! in_array((int) $task->container_id, $containerIds, true)) {
                $payload['main_container'] = null;
            }

            return $payload;
        })->all());
    }
}
