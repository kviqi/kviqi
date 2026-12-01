<?php

namespace App\Observers;

use App\Models\TaskCommentMention;

class TaskCommentMentionObserver
{
    /**
     * Handle the TaskCommentMention "created" event.
     *
     * TODO: Dispatch mention notifications (in-app / email) when notification delivery lands.
     */
    public function created(TaskCommentMention $taskCommentMention): void
    {
        //
    }
}
