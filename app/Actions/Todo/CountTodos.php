<?php

namespace App\Actions\Todo;

use App\Actions\Todo\Data\TodoCountsData;
use App\Models\Todo;
use App\Models\User;

class CountTodos
{
    /**
     * Count the person's open todos in each view, by the same scopes as `ListTodos`: Active
     * holds the `due` ones, Upcoming the `snoozed` ones. Completed todos are not counted,
     * whether or not the list shows them.
     */
    public function handle(User $user): TodoCountsData
    {
        return new TodoCountsData(
            active: Todo::query()->where('user_id', $user->id)->open()->due()->count(),
            upcoming: Todo::query()->where('user_id', $user->id)->open()->snoozed()->count(),
        );
    }
}
