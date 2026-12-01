<?php

namespace App\Models;

use App\Enums\ReactionEmoji;
use Database\Factories\TaskCommentReactionFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $task_comment_id
 * @property int $user_id
 * @property ReactionEmoji $emoji
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class TaskCommentReaction extends Model
{
    /** @use HasFactory<TaskCommentReactionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'emoji' => ReactionEmoji::class,
        ];
    }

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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
