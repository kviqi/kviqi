<?php

namespace App\Actions\Repository\Helpers;

use App\Models\AiRepository;
use App\Models\Container;
use App\Models\Task;

class ResolveTaskRepository
{
    /**
     * The repository an agent works on for a task: the one linked to the task's container.
     * A sprint without its own link uses one linked to another container of its series,
     * preferring the backlog, then the oldest container.
     */
    public function handle(Task $task): ?AiRepository
    {
        $container = Container::query()
            ->withoutGlobalScope('stack')
            ->whereKey($task->container_id)
            ->first(['id', 'stack_id', 'sprint_series_id']);

        if ($container === null) {
            return null;
        }

        return $this->forContainer($container);
    }

    /**
     * The repository resolved for a container: its own link first, else a link on another
     * container of its sprint series (preferring the backlog, then the oldest container).
     */
    public function forContainer(Container $container): ?AiRepository
    {
        return AiRepository::query()
            ->withoutGlobalScope('stack')
            ->select('ai_repositories.*')
            ->where('ai_repositories.stack_id', $container->stack_id)
            ->join('container_repositories', 'container_repositories.repository_id', '=', 'ai_repositories.id')
            ->join('containers', 'containers.id', '=', 'container_repositories.container_id')
            ->whereNull('containers.deleted_at')
            ->where(fn ($linked) => $linked
                ->where('containers.id', $container->id)
                ->when($container->sprint_series_id !== null, fn ($series) => $series
                    ->orWhere('containers.sprint_series_id', $container->sprint_series_id)))
            ->orderByRaw(
                'CASE WHEN containers.id = ? THEN 0 WHEN containers.sprint_series_role = ? THEN 1 ELSE 2 END',
                [$container->id, 'backlog'],
            )
            ->orderBy('containers.id')
            ->first();
    }
}
