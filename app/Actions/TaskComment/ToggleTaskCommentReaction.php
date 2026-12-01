<?php

namespace App\Actions\TaskComment;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Shared\Data\ToggleReactionData;
use App\Actions\Shared\Helpers\ToggleSingleReaction;
use App\Actions\TaskComment\Data\TaskCommentData;
use App\Models\TaskComment;
use App\Models\User;

class ToggleTaskCommentReaction
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
        private readonly ToggleSingleReaction $toggleSingleReaction,
    ) {}

    public function handle(User $user, TaskComment $comment, ToggleReactionData $data): TaskCommentData
    {
        $this->toggleSingleReaction->handle($comment->reactions(), $user, $data->emoji);

        $fresh = $comment->fresh(['user', 'parent', 'mentions.mentionedUser', 'reactions']);

        $replies = $fresh->isRoot()
            ? $fresh->replies()
                ->with(['user', 'parent', 'mentions.mentionedUser', 'reactions'])
                ->orderBy('created_at')
                ->get()
            : collect();

        $this->broadcastStackChange->forUser($user, 'comment', $fresh->public_id, [
            'task_public_id' => $comment->loadMissing('task')->task->public_id,
        ]);

        return TaskCommentData::fromModel($fresh, $user, $replies);
    }
}
