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

class ArchiveActivityGroup
{
    public const string COMPLETED_TODO_KEY = 'completed_todo_on_archive';

    public function __construct(
        private readonly ActivityGroupLines $activityGroupLines,
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Mark a For you row done: every line about its task leaves the inbox for Done, read and no
     * longer put off, and any open linked todo is marked done too (and remembered on its line so
     * restoring the row can reopen it).
     *
     * @throws ModelNotFoundException when the line is not theirs
     */
    public function handle(User $user, string $id): void
    {
        $lines = $this->activityGroupLines->handle($user, $id)->whereNull('archived_at');
        $todoIds = (clone $lines)->whereNotNull('todo_id')->pluck('todo_id');

        [$archived, $completedTodoCount] = DB::transaction(function () use ($lines, $todoIds, $user): array {
            $completedTodoIds = $todoIds->isEmpty()
                ? []
                : Todo::query()
                    ->where('user_id', $user->id)
                    ->whereIn('id', $todoIds)
                    ->open()
                    ->pluck('id')
                    ->all();

            $completed = $completedTodoIds === []
                ? 0
                : Todo::query()
                    ->whereIn('id', $completedTodoIds)
                    ->update(['completed_at' => now()]);

            $linesToMark = $completedTodoIds === []
                ? collect()
                : (clone $lines)->whereIn('todo_id', $completedTodoIds)->get();

            $count = $lines->update([
                'archived_at' => now(),
                'remind_at' => null,
                'read_at' => DB::raw('COALESCE(read_at, CURRENT_TIMESTAMP)'),
            ]);

            foreach ($linesToMark as $line) {
                /** @var DatabaseNotification $line */
                $data = $line->data;
                $data[self::COMPLETED_TODO_KEY] = true;
                $line->forceFill(['data' => $data])->save();
            }

            return [$count, $completed];
        });

        if ($completedTodoCount > 0) {
            $this->broadcastUserChange->handle($user->id, 'todo');
        }

        if ($archived > 0) {
            $this->broadcastUserChange->handle($user->id, NotifyActivity::SUBJECT);
        }
    }
}
