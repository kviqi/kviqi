<?php

namespace App\Actions\Container;

use App\Actions\Container\Data\ProjectAttentionTaskData;
use App\Actions\Container\Data\ProjectOverviewData;
use App\Enums\StatusType;
use App\Models\Container;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\DataCollection;

class GetProjectOverview
{
    /** A task in progress with no change for this many days is stuck. */
    public const int STUCK_AFTER_DAYS = 7;

    /** How many tasks the overview lists as needing attention. */
    public const int MAX_ATTENTION = 5;

    /** The columns the overview reads from a task. */
    private const array TASK_COLUMNS = ['id', 'public_id', 'title', 'due_date', 'updated_at', 'status_id'];

    /**
     * How the project is going, counted over its top-level tasks and the
     * tasks placed in it from elsewhere, each in the status it has here.
     */
    public function handle(Container $container): ProjectOverviewData
    {
        $tasks = $this->tasks($container);
        $today = CarbonImmutable::today();
        $weekEnd = $today->addDays(7);
        $stuckBefore = CarbonImmutable::now()->subDays(self::STUCK_AFTER_DAYS);

        $open = $tasks->filter(fn (array $task): bool => $task['type']->countsTowardWorkload());
        $active = $open->filter(fn (array $task): bool => $task['type'] === StatusType::Active);
        $overdue = $open->filter(fn (array $task): bool => $task['due']?->lessThan($today) ?? false)->sortBy('due');
        $stuck = $active->filter(fn (array $task): bool => $task['updated_at']->lessThan($stuckBefore))->sortBy('updated_at');
        $dueThisWeek = $open->filter(fn (array $task): bool => $task['due'] !== null
            && $task['due']->greaterThanOrEqualTo($today)
            && $task['due']->lessThan($weekEnd));

        $needsAttention = $overdue->map(fn (array $task) => $this->attention($task, 'overdue'))
            ->concat($stuck->diffKeys($overdue)->map(fn (array $task) => $this->attention($task, 'stuck')))
            ->take(self::MAX_ATTENTION)
            ->values();

        return new ProjectOverviewData(
            task_count: $tasks->count(),
            done_count: $tasks->count() - $open->count(),
            active_count: $active->count(),
            overdue_count: $overdue->count(),
            stuck_count: $stuck->count(),
            due_this_week_count: $dueThisWeek->count(),
            unassigned_count: $open->reject(fn (array $task): bool => $task['assigned'])->count(),
            needs_attention: ProjectAttentionTaskData::collect($needsAttention, DataCollection::class),
        );
    }

    /**
     * The project's own top-level tasks and the tasks placed in it, each with
     * just what the overview counts, keyed by public id.
     *
     * @return Collection<string, array{public_id: string, title: string, type: StatusType, due: CarbonImmutable|null, due_date: string|null, updated_at: CarbonImmutable, assigned: bool}>
     */
    private function tasks(Container $container): Collection
    {
        $own = Task::query()
            ->select(self::TASK_COLUMNS)
            ->with('status:id,type')
            ->withCount('assignees')
            ->where('container_id', $container->id)
            ->whereNull('parent_task_id')
            ->get()
            ->map(fn (Task $task): array => $this->row($task, $task->status->type));

        $placed = TaskContainerPlacement::query()
            ->select(['id', 'task_id', 'status_id'])
            ->with([
                'status:id,type',
                'task' => fn ($query) => $query->select(self::TASK_COLUMNS)->withCount('assignees'),
            ])
            ->where('container_id', $container->id)
            ->get()
            ->filter(fn (TaskContainerPlacement $placement): bool => $placement->task !== null)
            ->map(fn (TaskContainerPlacement $placement): array => $this->row($placement->task, $placement->status->type));

        return $own->concat($placed)->keyBy('public_id');
    }

    /**
     * @return array{public_id: string, title: string, type: StatusType, due: CarbonImmutable|null, due_date: string|null, updated_at: CarbonImmutable, assigned: bool}
     */
    private function row(Task $task, StatusType $type): array
    {
        $dueDate = $task->due_date?->toDateString();

        return [
            'public_id' => $task->public_id,
            'title' => $task->title,
            'type' => $type,
            'due' => $dueDate === null ? null : CarbonImmutable::parse($dueDate),
            'due_date' => $dueDate,
            'updated_at' => CarbonImmutable::parse($task->updated_at),
            'assigned' => $task->assignees_count > 0,
        ];
    }

    /**
     * @param  array{public_id: string, title: string, due_date: string|null, updated_at: CarbonImmutable}  $task
     * @param  'overdue'|'stuck'  $reason
     */
    private function attention(array $task, string $reason): ProjectAttentionTaskData
    {
        return new ProjectAttentionTaskData(
            public_id: $task['public_id'],
            title: $task['title'],
            reason: $reason,
            due_date: $task['due_date'],
            updated_at: $task['updated_at']->toIso8601String(),
        );
    }
}
