<?php

namespace App\Actions\Activity;

use App\Actions\Activity\Helpers\ActivityGroupLines;
use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;

class RestoreActivityGroup
{
    public function __construct(
        private readonly ActivityGroupLines $activityGroupLines,
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Put a For you row the person marked done back in their inbox. Its lines stay read, and any
     * todo that archiving the row completed is reopened.
     *
     * @throws ModelNotFoundException when the line is not theirs
     */
    public function handle(User $user, string $id): void
    {
        $lines = $this->activityGroupLines->handle($user, $id)->whereNotNull('archived_at');

        [$restored, $reopenedTodos] = DB::transaction(function () use ($lines, $user): array {
            $linesWithCompletedTodo = (clone $lines)
                ->whereNotNull('todo_id')
                ->get()
                ->filter(fn (DatabaseNotification $line): bool => ($line->data[ArchiveActivityGroup::COMPLETED_TODO_KEY] ?? false) === true);

            $todoIds = $linesWithCompletedTodo
                ->pluck('todo_id')
                ->filter()
                ->map(fn ($todoId): int => (int) $todoId)
                ->unique()
                ->values();

            $count = $lines->update(['archived_at' => null]);
            $reopened = 0;

            if ($todoIds->isNotEmpty()) {
                $reopened = Todo::query()
                    ->where('user_id', $user->id)
                    ->whereIn('id', $todoIds)
                    ->whereNotNull('completed_at')
                    ->update(['completed_at' => null]);

                foreach ($linesWithCompletedTodo as $line) {
                    $data = $line->data;
                    unset($data[ArchiveActivityGroup::COMPLETED_TODO_KEY]);
                    $line->forceFill(['data' => $data])->save();
                }
            }

            return [$count, $reopened];
        });

        if ($reopenedTodos > 0) {
            $this->broadcastUserChange->handle($user->id, 'todo');
        }

        if ($restored > 0) {
            $this->broadcastUserChange->handle($user->id, NotifyActivity::SUBJECT);
        }
    }
}
