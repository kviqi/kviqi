<?php

namespace App\Actions\Todo\Helpers;

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ResolveLinkableTask
{
    /**
     * Resolve a task the user may link to a personal todo.
     *
     * @throws ValidationException
     */
    public function handle(User $user, string $taskPublicId): Task
    {
        $task = Task::query()->where('public_id', $taskPublicId)->first();

        if ($task === null || ! Gate::forUser($user)->allows('view', $task)) {
            throw ValidationException::withMessages([
                'task_public_id' => ['The selected task is invalid.'],
            ]);
        }

        return $task;
    }
}
