<?php

namespace App\Actions\Todo;

use App\Actions\Realtime\BroadcastUserChange;
use App\Actions\Todo\Data\TodoData;
use App\Models\Todo;

class ReopenTodo
{
    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    public function handle(Todo $todo): TodoData
    {
        if ($todo->completed_at !== null) {
            $todo->update(['completed_at' => null]);
        }

        $this->broadcastUserChange->handle((int) $todo->user_id, 'todo', $todo->public_id);

        return TodoData::fromModel($todo->fresh(TodoData::relations()));
    }
}
