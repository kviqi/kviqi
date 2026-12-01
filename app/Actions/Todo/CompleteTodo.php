<?php

namespace App\Actions\Todo;

use App\Actions\Activity\Helpers\ClearTodoActivity;
use App\Actions\Realtime\BroadcastUserChange;
use App\Actions\Todo\Data\TodoData;
use App\Models\Todo;

class CompleteTodo
{
    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
        private readonly ClearTodoActivity $clearTodoActivity,
    ) {}

    /**
     * Mark the todo done, and clear the line it came with.
     */
    public function handle(Todo $todo): TodoData
    {
        if ($todo->completed_at === null) {
            $todo->update(['completed_at' => now()]);
        }

        $this->clearTodoActivity->handle($todo);

        $this->broadcastUserChange->handle((int) $todo->user_id, 'todo', $todo->public_id);

        return TodoData::fromModel($todo->fresh(TodoData::relations()));
    }
}
