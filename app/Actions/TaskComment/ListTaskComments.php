<?php

namespace App\Actions\TaskComment;

use App\Actions\TaskComment\Data\TaskCommentData;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Support\Collection;

class ListTaskComments
{
    /**
     * List root comments for a task with nested replies, mentions, and reaction aggregates.
     *
     * Soft-deleted roots (and their replies) are omitted.
     *
     * @return Collection<int, TaskCommentData>
     */
    public function handle(User $user, Task $task): Collection
    {
        $roots = TaskComment::query()
            ->where('task_id', $task->id)
            ->whereNull('parent_id')
            ->with(['user', 'parent', 'mentions.mentionedUser', 'reactions'])
            ->orderBy('created_at')
            ->get();

        $rootIds = $roots->pluck('id');

        $repliesByParent = TaskComment::query()
            ->whereIn('parent_id', $rootIds)
            ->with(['user', 'parent', 'mentions.mentionedUser', 'reactions'])
            ->orderBy('created_at')
            ->get()
            ->groupBy('parent_id');

        return $roots
            ->map(function (TaskComment $root) use ($user, $repliesByParent): TaskCommentData {
                $replies = $repliesByParent->get($root->id, collect());

                return TaskCommentData::fromModel($root, $user, $replies);
            })
            ->values();
    }
}
