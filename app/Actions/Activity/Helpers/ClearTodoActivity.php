<?php

namespace App\Actions\Activity\Helpers;

use App\Actions\Realtime\BroadcastUserChange;
use App\Models\Todo;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;

/**
 * Clears the lines a todo came with, such as an agent's "finished" line, into the archive, marked
 * read: the For you page shows a line and its todo as one, so once the todo is done or gone the
 * line is too.
 */
class ClearTodoActivity
{
    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    public function handle(Todo $todo): void
    {
        $cleared = DatabaseNotification::query()
            ->where('todo_id', $todo->id)
            ->whereNull('archived_at')
            ->update([
                'archived_at' => now(),
                'read_at' => DB::raw('COALESCE(read_at, CURRENT_TIMESTAMP)'),
            ]);

        if ($cleared > 0) {
            $this->broadcastUserChange->handle((int) $todo->user_id, NotifyActivity::SUBJECT);
        }
    }
}
