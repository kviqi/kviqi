<?php

namespace App\Models;

use App\Enums\TaskCommentAgentKind;
use Database\Factories\TaskCommentFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Laravel\Scout\Attributes\SearchUsingPrefix;
use Laravel\Scout\Searchable;

/**
 * @property int $id
 * @property string $public_id
 * @property int $task_id
 * @property int $user_id
 * @property int|null $parent_id
 * @property string $body
 * @property Carbon|null $edited_at
 * @property TaskCommentAgentKind|null $agent_kind what an agent's comment is, such as a question it stopped to ask
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 */
#[Unguarded]
class TaskComment extends Model
{
    /** @use HasFactory<TaskCommentFactory> */
    use HasFactory, Searchable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'edited_at' => 'datetime',
            'agent_kind' => TaskCommentAgentKind::class,
        ];
    }

    /**
     * Scout database engine columns (ILIKE; consistent with Task search).
     *
     * @return array<string, mixed>
     */
    #[SearchUsingPrefix(['public_id'])]
    public function toSearchableArray(): array
    {
        return [
            'public_id' => $this->public_id,
            'body' => $this->body,
        ];
    }

    /**
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Resolve a comment scoped to the authenticated user's stack / task visibility.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        $comment = static::query()
            ->where('public_id', $value)
            ->first();

        if ($comment === null) {
            return null;
        }

        $task = Task::query()->find($comment->task_id);

        if ($task === null) {
            return null;
        }

        // Reuse Task route visibility rules (stack + container membership).
        $resolvedTask = $task->resolveRouteBinding($task->public_id);

        return $resolvedTask !== null && $comment instanceof static ? $comment : null;
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The agent run that posted this comment as its result, if it is one.
     *
     * @return HasOne<AiRun, $this>
     */
    public function resultRun(): HasOne
    {
        return $this->hasOne(AiRun::class, 'result_comment_id')->withoutGlobalScope('stack');
    }

    /**
     * @return BelongsTo<TaskComment, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(TaskComment::class, 'parent_id');
    }

    /**
     * @return HasMany<TaskComment, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(TaskComment::class, 'parent_id');
    }

    /**
     * @return HasMany<TaskCommentMention, $this>
     */
    public function mentions(): HasMany
    {
        return $this->hasMany(TaskCommentMention::class);
    }

    /**
     * @return HasMany<TaskCommentReaction, $this>
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(TaskCommentReaction::class);
    }

    /**
     * @return HasMany<Todo, $this>
     */
    public function todos(): HasMany
    {
        return $this->hasMany(Todo::class);
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    public function isReply(): bool
    {
        return $this->parent_id !== null;
    }

    /**
     * The id of the root comment of this comment's thread.
     */
    public function threadRootId(): int
    {
        return $this->parent_id ?? $this->id;
    }

    /**
     * The root of a thread and its replies.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeInThread(Builder $query, int $rootId): Builder
    {
        return $query->where(fn (Builder $thread) => $thread->whereKey($rootId)->orWhere('parent_id', $rootId));
    }
}
