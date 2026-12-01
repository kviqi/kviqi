<?php

namespace App\Actions\PullRequest\Helpers;

use App\Models\Task;

class ResolveTaskStackId
{
    /**
     * The stack of the task's main container.
     */
    public function handle(Task $task): int
    {
        return (int) $task->container()->withoutGlobalScopes()->value('stack_id');
    }
}
