<?php

namespace App\Actions\Task;

use App\Actions\Task\Data\TaskActivityLogData;
use App\Models\Task;
use Illuminate\Support\Collection;

class ListTaskActivity
{
    /**
     * Return the activity log for a task, ordered newest-first.
     *
     * @return Collection<int, TaskActivityLogData>
     */
    public function handle(Task $task): Collection
    {
        return $task->activityLogs()
            ->with(['user', 'onBehalfOf', 'fromStatus', 'toStatus', 'fromContainer', 'toContainer'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($log) => TaskActivityLogData::fromModel($log));
    }
}
