<?php

namespace App\Models;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Enums\TaskPriority;
use App\Enums\TaskRoi;
use App\Enums\TaskType;
use App\Models\Concerns\LogsTaskActivity;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Laravel\Scout\Attributes\SearchUsingPrefix;
use Laravel\Scout\Searchable;

/**
 * @property int $id
 * @property string $public_id
 * @property int $container_id
 * @property int|null $parent_task_id
 * @property int|null $source_message_id the chat message it was made from, if any
 * @property int $status_id
 * @property int|null $team_id
 * @property TaskType $type
 * @property string $title
 * @property string|null $description
 * @property Carbon|null $due_date
 * @property int|null $time_estimate_minutes
 * @property int|null $sprint_points
 * @property TaskPriority|null $priority
 * @property TaskRoi|null $roi
 * @property int $sort_order
 * @property int|null $comments_count
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 */
#[Unguarded]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory, LogsTaskActivity, Searchable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TaskType::class,
            'priority' => TaskPriority::class,
            'roi' => TaskRoi::class,
            'due_date' => 'date',
            'sort_order' => 'integer',
            'time_estimate_minutes' => 'integer',
            'sprint_points' => 'integer',
        ];
    }

    /**
     * Scout database engine columns.
     *
     * Avoid SearchUsingFullText on nullable PostgreSQL columns: Scout builds
     * `to_tsvector(title) || to_tsvector(description)`, and `tsvector || NULL`
     * yields NULL so title matches never hit when description is null.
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
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Resolve a task scoped to the authenticated user's stack and container visibility.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        $task = static::withTrashed()
            ->where('public_id', $value)
            ->first();

        if ($task === null) {
            return null;
        }

        $container = $task->container()->withoutGlobalScope('stack')->first();

        if ($container === null) {
            return null;
        }

        if ($user->is_admin) {
            return $task instanceof static ? $task : null;
        }

        if ($container->stack_id !== $user->stack_id) {
            return null;
        }

        if ($user->isStackAdmin()) {
            return $task instanceof static ? $task : null;
        }

        $viewer = app(ContainerViewer::class);

        if ($viewer->allows($user, $container)) {
            return $task instanceof static ? $task : null;
        }

        $hasVisibleSecondaryPlacement = $task->secondaryPlacements()
            ->whereHas(
                'container',
                fn ($containerQuery) => $viewer->restrict($containerQuery, $user),
            )
            ->exists();

        return $hasVisibleSecondaryPlacement && $task instanceof static ? $task : null;
    }

    /**
     * The container this task belongs to.
     *
     * @return BelongsTo<Container, $this>
     */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    /**
     * The parent task when this task is a subtask.
     *
     * @return BelongsTo<Task, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'parent_task_id');
    }

    /**
     * The chat message this task was made from. Only people in that conversation may see the
     * link, so it is shown through `TaskSourceMessageForViewer`, never on its own.
     *
     * @return BelongsTo<ConversationMessage, $this>
     */
    public function sourceMessage(): BelongsTo
    {
        return $this->belongsTo(ConversationMessage::class, 'source_message_id');
    }

    /**
     * Direct subtasks of this task.
     *
     * @return HasMany<Task, $this>
     */
    public function subtasks(): HasMany
    {
        return $this->hasMany(Task::class, 'parent_task_id');
    }

    public function isSubtask(): bool
    {
        return $this->parent_task_id !== null;
    }

    public function isRoot(): bool
    {
        return $this->parent_task_id === null;
    }

    /**
     * The status of this task.
     *
     * @return BelongsTo<Status, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    /**
     * The team responsible for this task.
     *
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Agent runs working on this task that anyone who sees it may know about. Runs that
     * answer in a conversation are private to their requester, so they are left out.
     *
     * @return HasMany<AiRun, $this>
     */
    public function activeAgentRuns(): HasMany
    {
        return $this->hasMany(AiRun::class)->active()->outsideConversations();
    }

    /**
     * Users assigned to this task.
     *
     * @return BelongsToMany<User, $this>
     */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_assignees');
    }

    /**
     * Users who are stakeholders for this task.
     *
     * @return BelongsToMany<User, $this>
     */
    public function stakeholders(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_stakeholders');
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'task_tags');
    }

    /**
     * Activity log entries for this task.
     *
     * @return HasMany<TaskActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(TaskActivityLog::class);
    }

    /**
     * Secondary container placements for this task.
     *
     * @return HasMany<TaskContainerPlacement, $this>
     */
    public function secondaryPlacements(): HasMany
    {
        return $this->hasMany(TaskContainerPlacement::class);
    }

    /**
     * Whether the task is in this container: as its main container, or by a secondary placement.
     */
    public function isPlacedIn(int $containerId): bool
    {
        return (int) $this->container_id === $containerId
            || $this->secondaryPlacements()->where('container_id', $containerId)->exists();
    }

    /**
     * GitHub pull requests attached to this task.
     *
     * @return HasMany<TaskPullRequest, $this>
     */
    public function pullRequests(): HasMany
    {
        return $this->hasMany(TaskPullRequest::class);
    }

    /**
     * Comments on this task.
     *
     * @return HasMany<TaskComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }
}
