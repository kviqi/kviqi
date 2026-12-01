<?php

namespace App\Actions\Dashboard;

use App\Actions\Container\Helpers\VisibleContainerIds;
use App\Actions\Dashboard\Data\DashboardAssignedTaskData;
use App\Actions\Dashboard\Data\DashboardContainerTimeData;
use App\Actions\Dashboard\Data\DashboardStatsData;
use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Actions\Task\Helpers\RestrictTasksToContainers;
use App\Actions\Todo\Data\ListTodosData;
use App\Actions\Todo\Data\TodoData;
use App\Actions\Todo\ListTodos;
use App\Enums\StatusType;
use App\Models\Container;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\LaravelData\DataCollection;

class GetDashboardStats
{
    private const int TODOS_LIMIT = 15;

    private const int ASSIGNED_TASKS_LIMIT = 15;

    public function __construct(
        private readonly ListTodos $listTodos,
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
        private readonly VisibleContainerIds $visibleContainerIds,
        private readonly RestrictTasksToContainers $restrictTasksToContainers,
    ) {}

    public function handle(User $user): DashboardStatsData
    {
        $visibleContainerIds = $this->visibleContainerIds->handle($user);

        $assignedTasks = $this->assignedTasksQuery($user)
            ->with(['status', ...$this->restrictTasksToContainers->eagerLoads($visibleContainerIds)])
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->orderByDesc('updated_at')
            ->limit(self::ASSIGNED_TASKS_LIMIT)
            ->get()
            ->map(function (Task $task) use ($visibleContainerIds): DashboardAssignedTaskData {
                $container = $this->shownContainer($task, $visibleContainerIds);

                return new DashboardAssignedTaskData(
                    public_id: $task->public_id,
                    title: $task->title,
                    container_public_id: $container->public_id,
                    container_name: $container->name,
                    status_name: $task->status->name,
                    status_color: $task->status->color ?? '',
                    status_type: $task->status->type,
                    due_date: $task->due_date?->toDateString(),
                    time_estimate_minutes: $task->time_estimate_minutes,
                );
            });

        $containerTimeAllocations = $this->buildContainerTimeAllocations($user, $visibleContainerIds);
        $todos = $this->listTodos->handle(
            $user,
            ListTodosData::from([]),
            self::TODOS_LIMIT,
        );

        return new DashboardStatsData(
            assigned_tasks: DashboardAssignedTaskData::collect($assignedTasks, DataCollection::class),
            assigned_total: $assignedTasks->count() < self::ASSIGNED_TASKS_LIMIT
                ? $assignedTasks->count()
                : $this->assignedTasksQuery($user)->count(),
            container_time_allocations: DashboardContainerTimeData::collect($containerTimeAllocations, DataCollection::class),
            todos: TodoData::collect($todos, DataCollection::class),
        );
    }

    /**
     * The container a row names: one the viewer can see. The visibility scope on the
     * query guarantees the task is in at least one of them.
     *
     * @param  list<int>|null  $visibleContainerIds
     */
    private function shownContainer(Task $task, ?array $visibleContainerIds): Container
    {
        return $this->restrictTasksToContainers->container($task, $visibleContainerIds) ?? $task->container;
    }

    /**
     * @param  list<int>|null  $visibleContainerIds
     * @return Collection<int, DashboardContainerTimeData>
     */
    private function buildContainerTimeAllocations(User $user, ?array $visibleContainerIds): Collection
    {
        $tasks = $this->assignedTasksQuery($user)
            ->whereNotNull('time_estimate_minutes')
            ->where('time_estimate_minutes', '>', 0)
            ->with($this->restrictTasksToContainers->eagerLoads($visibleContainerIds))
            ->get(['id', 'container_id', 'time_estimate_minutes']);

        if ($tasks->isEmpty()) {
            return collect();
        }

        $totalsByContainer = $tasks
            ->map(fn (Task $task): array => [
                'container' => $this->shownContainer($task, $visibleContainerIds),
                'minutes' => (int) $task->time_estimate_minutes,
            ])
            ->groupBy(fn (array $row): int => (int) $row['container']->id)
            ->map(function (Collection $containerTasks): array {
                $container = $containerTasks->first()['container'];

                return [
                    'container_public_id' => $container->public_id,
                    'container_name' => $container->name,
                    'total_minutes' => (int) $containerTasks->sum('minutes'),
                ];
            })
            ->sortByDesc('total_minutes')
            ->values();

        $largestTotal = (int) $totalsByContainer->max('total_minutes');

        if ($largestTotal === 0) {
            return collect();
        }

        return $totalsByContainer->map(fn (array $row): DashboardContainerTimeData => new DashboardContainerTimeData(
            container_public_id: $row['container_public_id'],
            container_name: $row['container_name'],
            total_minutes: $row['total_minutes'],
            share_percent: round(($row['total_minutes'] / $largestTotal) * 100, 1),
        ));
    }

    /**
     * @return Builder<Task>
     */
    private function assignedTasksQuery(User $user): Builder
    {
        return $this->applyVisibleTasksScope
            ->handle(
                Task::query()->whereHas(
                    'assignees',
                    fn (Builder $assigneeQuery) => $assigneeQuery->where('users.id', $user->id),
                ),
                $user,
            )
            ->whereHas(
                'status',
                fn (Builder $statusQuery) => $statusQuery->whereNotIn('type', StatusType::excludedFromWorkload()),
            );
    }
}
