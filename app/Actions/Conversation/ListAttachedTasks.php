<?php

namespace App\Actions\Conversation;

use App\Actions\Task\Data\TaskSummaryData;
use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;

class ListAttachedTasks
{
    public function __construct(
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
    ) {}

    /**
     * The tasks a chat was started about (`Conversation::attachedTasks()`) that the person can
     * still see, oldest first, for the chat's "Attached" strip. Deleted tasks are left out.
     *
     * @param  Conversation  $conversation  one the person takes part in
     * @return Collection<int, TaskSummaryData>
     */
    public function handle(User $user, Conversation $conversation): Collection
    {
        return $this->applyVisibleTasksScope
            ->handle(Task::query(), $user)
            ->whereIn('tasks.id', $conversation->attachedTasks()->select('tasks.id'))
            ->with('status')
            ->orderBy('tasks.id')
            ->get()
            ->map(fn (Task $task): TaskSummaryData => TaskSummaryData::fromModel($task))
            ->values()
            ->toBase();
    }
}
