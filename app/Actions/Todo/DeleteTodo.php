<?php

namespace App\Actions\Todo;

use App\Actions\Activity\Helpers\ClearTodoActivity;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\Todo;

class DeleteTodo
{
    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
        private readonly ClearTodoActivity $clearTodoActivity,
    ) {}

    /**
     * Delete the todo, and clear the line it came with first, so it does not come back as an update.
     */
    public function handle(Todo $todo): void
    {
        $userId = (int) $todo->user_id;
        $publicId = $todo->public_id;

        $this->clearTodoActivity->handle($todo);

        $todo->delete();

        $this->broadcastUserChange->handle($userId, 'todo', $publicId);
    }
}
