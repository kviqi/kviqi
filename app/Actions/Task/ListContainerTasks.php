<?php

namespace App\Actions\Task;

use App\Actions\Container\Data\ContainerTaskFilterData;
use App\Actions\Container\Helpers\VisibleContainerIds;
use App\Actions\Task\Data\ContainerTaskData;
use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Enums\StatusType;
use App\Models\Container;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\LaravelData\DataCollection;

class ListContainerTasks
{
    public function __construct(
        private readonly VisibleContainerIds $visibleContainerIds,
    ) {}

    /**
     * @param  User  $viewer  containers this user cannot see are hidden on the rows
     * @return DataCollection<int, ContainerTaskData>
     */
    public function handle(
        Container $container,
        User $viewer,
        bool $includeSubtasks = false,
        bool $includeDone = false,
        ?ContainerTaskFilterData $filters = null,
    ): DataCollection {
        $visibleContainerIds = $this->visibleContainerIds->handle($viewer);

        $rows = $this->mainTaskRows($container, $includeSubtasks, $includeDone, $filters, $visibleContainerIds)
            ->merge($this->secondaryTaskRows($container, $includeDone, $filters, $visibleContainerIds))
            ->sortBy([
                ['viewed_status.sort_order', 'asc'],
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])
            ->values();

        return ContainerTaskData::collect($rows, DataCollection::class);
    }

    /**
     * @return Closure(Builder<Status>): Builder<Status>
     */
    private function notDoneStatus(): Closure
    {
        return fn (Builder $statusQuery): Builder => $statusQuery->where('type', '!=', StatusType::Done->value);
    }

    /**
     * @param  list<int>|null  $visibleContainerIds
     * @return Collection<int, ContainerTaskData>
     */
    private function mainTaskRows(
        Container $container,
        bool $includeSubtasks,
        bool $includeDone,
        ?ContainerTaskFilterData $filters,
        ?array $visibleContainerIds,
    ): Collection {
        $rows = Task::with(array_merge(
            TaskSecondaryPlacementHelper::taskPayloadRelations(),
            ['parent.status'],
        ))
            ->withCount([
                'comments' => fn ($query) => $query->whereNull('deleted_at'),
                'subtasks',
            ])
            ->where('container_id', $container->id)
            ->when(! $includeSubtasks, fn ($query) => $query->whereNull('parent_task_id'))
            ->when(! $includeDone, fn (Builder $query) => $query->whereHas('status', $this->notDoneStatus()))
            ->tap(fn (Builder $query) => $this->applyTaskFilters($query, $filters))
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Task $task): ContainerTaskData => ContainerTaskData::fromViewedContainer(
                task: $task,
                viewedContainer: $container,
                viewedStatus: $task->status,
                isMainContainer: true,
                sortOrder: $task->sort_order,
                visibleContainerIds: $visibleContainerIds,
            ))
            ->values();

        return collect($rows);
    }

    /**
     * @param  list<int>|null  $visibleContainerIds
     * @return Collection<int, ContainerTaskData>
     */
    private function secondaryTaskRows(
        Container $container,
        bool $includeDone,
        ?ContainerTaskFilterData $filters,
        ?array $visibleContainerIds,
    ): Collection {
        $rows = TaskContainerPlacement::with([
            'status',
            'task' => fn ($query) => $query
                ->with(array_merge(
                    TaskSecondaryPlacementHelper::taskPayloadRelations(),
                    ['parent.status'],
                ))
                ->withCount([
                    'comments' => fn ($countQuery) => $countQuery->whereNull('deleted_at'),
                    'subtasks',
                ]),
        ])
            ->where('container_id', $container->id)
            ->when(! $includeDone, fn (Builder $placementQuery) => $placementQuery->whereHas('status', $this->notDoneStatus()))
            ->when(
                $filters?->isActive() === true,
                fn (Builder $placementQuery) => $placementQuery->whereHas(
                    'task',
                    fn (Builder $taskQuery) => $this->applyTaskFilters($taskQuery, $filters),
                ),
            )
            ->orderBy('sort_order')
            ->get()
            ->map(fn (TaskContainerPlacement $placement): ContainerTaskData => ContainerTaskData::fromViewedContainer(
                task: $placement->task,
                viewedContainer: $container,
                viewedStatus: $placement->status,
                isMainContainer: false,
                sortOrder: $placement->sort_order,
                visibleContainerIds: $visibleContainerIds,
            ))
            ->values();

        return collect($rows);
    }

    /**
     * Narrow a task query to the saved view. An empty filter leaves the query unchanged.
     *
     * @param  Builder<Task>  $query
     */
    private function applyTaskFilters(Builder $query, ?ContainerTaskFilterData $filters): void
    {
        if ($filters === null || ! $filters->isActive()) {
            return;
        }

        $query
            ->when($filters->types !== [], fn (Builder $filtered) => $filtered->whereIn('type', $filters->types))
            ->when($filters->priorities !== [], fn (Builder $filtered) => $filtered->whereIn('priority', $filters->priorities))
            ->when($filters->team_keys !== [], fn (Builder $filtered) => $filtered->whereHas(
                'team',
                fn (Builder $teamQuery) => $teamQuery->whereIn('key', $filters->team_keys),
            ))
            ->when($filters->assignee_emails !== [], fn (Builder $filtered) => $filtered->whereHas(
                'assignees',
                fn (Builder $assigneeQuery) => $assigneeQuery->whereIn('email', $filters->assignee_emails),
            ));
    }
}
