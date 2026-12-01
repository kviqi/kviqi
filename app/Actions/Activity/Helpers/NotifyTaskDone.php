<?php

namespace App\Actions\Activity\Helpers;

use App\Enums\ActivityKind;
use App\Models\Task;
use App\Models\User;

class NotifyTaskDone
{
    public function __construct(
        private readonly NotifyActivity $notifyActivity,
    ) {}

    /**
     * Tell a task's stakeholders it is done. The task's activity log calls it when the task
     * moves into a done status from one that was not, however it was moved.
     */
    public function handle(Task $task, ?User $actor): void
    {
        $this->notifyActivity->handle(
            $task->stakeholders()->get(),
            $actor,
            ActivityKind::TaskDone,
            $task,
            $actor !== null ? "{$actor->name} finished {$task->title}" : "{$task->title} is done",
        );
    }
}
