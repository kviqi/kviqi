<?php

namespace App\Models;

use Database\Factories\TodoFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Laravel\Scout\Attributes\SearchUsingPrefix;
use Laravel\Scout\Searchable;

/**
 * @property int $id
 * @property string $public_id
 * @property int $user_id
 * @property int|null $task_id
 * @property int|null $task_comment_id
 * @property int|null $conversation_message_id the conversation message it was made from, null once that is deleted
 * @property string $title
 * @property string|null $description
 * @property Carbon|null $deadline
 * @property Carbon|null $todo_date
 * @property Carbon|null $remind_at
 * @property Carbon|null $completed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class Todo extends Model
{
    /** @use HasFactory<TodoFactory> */
    use HasFactory, Searchable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'todo_date' => 'date',
            'remind_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Scout database engine columns (ILIKE; see Task::toSearchableArray).
     *
     * @return array<string, mixed>
     */
    #[SearchUsingPrefix(['public_id'])]
    public function toSearchableArray(): array
    {
        return [
            'public_id' => $this->public_id,
            'title' => $this->title,
            'description' => $this->description,
        ];
    }

    /**
     * Todos that are not completed.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('completed_at');
    }

    /**
     * Todos in the Active view: no reminder, or one that has come.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeDue(Builder $query): Builder
    {
        return $query->where(fn (Builder $due) => $due->whereNull('remind_at')->orWhere('remind_at', '<=', now()));
    }

    /**
     * Todos in the Upcoming view: snoozed until a reminder that has not come yet.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeSnoozed(Builder $query): Builder
    {
        return $query->where('remind_at', '>', now());
    }

    /**
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Resolve a todo scoped to the authenticated user (platform admins may access any).
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        $query = static::query()->where('public_id', $value);

        if (! $user->is_admin) {
            $query->where('user_id', $user->id);
        }

        $todo = $query->first();

        return $todo instanceof static ? $todo : null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The newest line the todo came with that its owner has not cleared, such as an agent's
     * "finished" line, which the For you page shows on the todo.
     *
     * @return HasOne<DatabaseNotification, $this>
     */
    public function activity(): HasOne
    {
        return $this->hasOne(DatabaseNotification::class, 'todo_id')->whereNull('archived_at')->latest();
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * @return BelongsTo<TaskComment, $this>
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(TaskComment::class, 'task_comment_id');
    }

    /**
     * The conversation message this todo was made from.
     *
     * @return BelongsTo<ConversationMessage, $this>
     */
    public function conversationMessage(): BelongsTo
    {
        return $this->belongsTo(ConversationMessage::class);
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function isSnoozed(): bool
    {
        return $this->remind_at !== null && $this->remind_at->isFuture();
    }
}
