<?php

namespace App\Models;

use App\Enums\TaskActivityEvent;
use Database\Factories\TaskActivityLogFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Append-only activity log for task lifecycle events.
 *
 * @property int $id
 * @property int $task_id
 * @property int|null $user_id
 * @property int|null $on_behalf_of_user_id
 * @property TaskActivityEvent $event
 * @property int|null $from_status_id
 * @property string|null $from_status_name
 * @property string|null $from_status_type
 * @property int|null $to_status_id
 * @property string|null $to_status_name
 * @property string|null $to_status_type
 * @property int|null $from_container_id
 * @property int|null $to_container_id
 * @property Carbon|null $created_at
 */
#[Unguarded]
class TaskActivityLog extends Model
{
    /** @use HasFactory<TaskActivityLogFactory> */
    use HasFactory;

    /** Append-only — no updated_at column. */
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => TaskActivityEvent::class,
        ];
    }

    /**
     * The task this log entry belongs to.
     *
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * The user who triggered the event: a person, or an agent's user (nullable for console/seeder actions).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The person an agent acted for when it made the change: who started its run.
     *
     * @return BelongsTo<User, $this>
     */
    public function onBehalfOf(): BelongsTo
    {
        return $this->belongsTo(User::class, 'on_behalf_of_user_id');
    }

    /**
     * The status the task was in before this event (nullable).
     *
     * @return BelongsTo<Status, $this>
     */
    public function fromStatus(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'from_status_id');
    }

    /**
     * The status the task moved to (nullable).
     *
     * @return BelongsTo<Status, $this>
     */
    public function toStatus(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'to_status_id');
    }

    /**
     * The container the task was in before this event (nullable).
     *
     * @return BelongsTo<Container, $this>
     */
    public function fromContainer(): BelongsTo
    {
        return $this->belongsTo(Container::class, 'from_container_id');
    }

    /**
     * The container the task moved to (nullable).
     *
     * @return BelongsTo<Container, $this>
     */
    public function toContainer(): BelongsTo
    {
        return $this->belongsTo(Container::class, 'to_container_id');
    }
}
