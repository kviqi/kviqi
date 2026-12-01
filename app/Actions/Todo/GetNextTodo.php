<?php

namespace App\Actions\Todo;

use App\Actions\Todo\Data\NextTodoData;
use App\Models\Todo;
use App\Models\User;

class GetNextTodo
{
    /**
     * Return the next open, unsnoozed personal todo for the user, or null.
     */
    public function handle(User $user): ?NextTodoData
    {
        $todo = Todo::query()
            ->where('user_id', $user->id)
            ->whereNull('completed_at')
            ->where(function ($builder): void {
                $builder->whereNull('remind_at')
                    ->orWhere('remind_at', '<=', now());
            })
            ->with(['task.container'])
            ->orderByRaw('deadline IS NULL')
            ->orderBy('deadline')
            ->orderBy('created_at')
            ->first();

        return $todo !== null ? NextTodoData::fromModel($todo) : null;
    }
}
