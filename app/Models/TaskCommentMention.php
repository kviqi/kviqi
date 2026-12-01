<?php

namespace App\Models;

use App\Observers\TaskCommentMentionObserver;
use Database\Factories\TaskCommentMentionFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $task_comment_id
 * @property int $mentioned_user_id
 */
#[Unguarded]
#[ObservedBy([TaskCommentMentionObserver::class])]
class TaskCommentMention extends Model
{
    /** @use HasFactory<TaskCommentMentionFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return BelongsTo<TaskComment, $this>
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(TaskComment::class, 'task_comment_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function mentionedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentioned_user_id');
    }
}
