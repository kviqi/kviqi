<?php

namespace App\Actions\Task\Helpers;

use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;

class VisibleTask
{
    public function __construct(
        private readonly Gate $gate,
    ) {}

    /**
     * The task when this person can still see it, otherwise null. Used where a task travels
     * with something private to the person, such as an inbox message or a follow-up.
     */
    public function handle(User $viewer, ?Task $task): ?Task
    {
        return $task !== null && $this->gate->forUser($viewer)->allows('view', $task) ? $task : null;
    }
}
