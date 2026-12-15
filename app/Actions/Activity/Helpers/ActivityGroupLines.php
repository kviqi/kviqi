<?php

namespace App\Actions\Activity\Helpers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Notifications\DatabaseNotification;

/**
 * The lines of one For you row: every line of the person's about the same task as the given one, or
 * only that line when it is about no task.
 */
class ActivityGroupLines
{
    /**
     * @return Builder<DatabaseNotification>
     *
     * @throws ModelNotFoundException when the line is not theirs
     */
    public function handle(User $user, string $id): Builder
    {
        $line = $user->notifications()->findOrFail($id);

        return $user->notifications()
            ->getQuery()
            ->reorder()
            ->when(
                $line->task_id === null,
                fn (Builder $query) => $query->whereKey($line->id),
                fn (Builder $query) => $query->where('task_id', $line->task_id),
            );
    }
}
