<?php

namespace App\Actions\TaskComment;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\TaskComment\Data\TaskCommentData;
use App\Actions\TaskComment\Data\UpdateTaskCommentData;
use App\Actions\TaskComment\Helpers\ParseTaskCommentMentions;
use App\Actions\TaskComment\Helpers\StartMentionedAgents;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateTaskComment
{
    public function __construct(
        private readonly ParseTaskCommentMentions $parseTaskCommentMentions,
        private readonly StartMentionedAgents $startMentionedAgents,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $user, TaskComment $comment, UpdateTaskCommentData $data): TaskCommentData
    {
        $comment->loadMissing('task.container');

        $mentionedUsers = $this->parseTaskCommentMentions->handle(
            $comment->task,
            $data->body,
            $data->mentioned_user_emails,
        );

        DB::transaction(function () use ($user, $comment, $data, $mentionedUsers): void {
            $comment->update([
                'body' => $data->body,
                'edited_at' => now(),
            ]);

            $this->parseTaskCommentMentions->sync($comment, $mentionedUsers);
            $this->startMentionedAgents->handle($user, $comment->task, $comment, $mentionedUsers);
        });

        $fresh = $comment->fresh(['user', 'parent', 'mentions.mentionedUser', 'reactions']);

        $replies = $fresh->isRoot()
            ? $fresh->replies()
                ->with(['user', 'parent', 'mentions.mentionedUser', 'reactions'])
                ->orderBy('created_at')
                ->get()
            : collect();

        $this->broadcastStackChange->forUser($user, 'comment', $fresh->public_id, ['task_public_id' => $comment->task->public_id]);

        return TaskCommentData::fromModel($fresh, $user, $replies);
    }
}
