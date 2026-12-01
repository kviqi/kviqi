<?php

namespace App\Policies;

use App\Models\TaskComment;
use App\Models\User;

class TaskCommentPolicy
{
    /**
     * Only the author may update a comment.
     */
    public function update(User $user, TaskComment $comment): bool
    {
        return (int) $comment->user_id === (int) $user->id;
    }

    /**
     * The author or a stack admin for the comment's task stack may soft-delete.
     */
    public function delete(User $user, TaskComment $comment): bool
    {
        if ((int) $comment->user_id === (int) $user->id) {
            return true;
        }

        $comment->loadMissing('task.container');

        return $user->isStackAdmin()
            && (int) $comment->task->container->stack_id === (int) $user->stack_id;
    }
}
