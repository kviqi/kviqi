<?php

namespace App\Models;

use App\Enums\AgentApprovalKind;
use App\Enums\AgentApprovalStatus;
use Database\Factories\AiApprovalFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A change an agent proposed during a run, waiting for the person who started the run.
 * It holds the exact action and its hash. Approving runs that action as the approver.
 *
 * @property int $id
 * @property string $public_id
 * @property int $run_id
 * @property int $requested_by
 * @property int $agent_id
 * @property AgentApprovalKind $kind
 * @property array<string, mixed> $action
 * @property string $action_hash
 * @property AgentApprovalStatus $status
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property Carbon $expires_at
 * @property string|null $result_message
 * @property list<string>|null $created_task_public_ids the tasks an approved `create_tasks` approval created
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class AiApproval extends Model
{
    /** @use HasFactory<AiApprovalFactory> */
    use HasFactory;

    /**
     * How long an approval can be decided after it is proposed.
     */
    public const int EXPIRES_AFTER_DAYS = 7;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => AgentApprovalKind::class,
            'status' => AgentApprovalStatus::class,
            'action' => 'array',
            'created_task_public_ids' => 'array',
            'decided_at' => 'datetime',
            'expires_at' => 'datetime',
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
     * Resolve only an approval the signed-in user requested. There is no admin bypass:
     * nobody else sees or decides it, so others get a 404.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        $approval = static::query()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->where('requested_by', $user->id)
            ->first();

        return $approval instanceof static ? $approval : null;
    }

    /**
     * Approvals still waiting for this person's decision: pending and not expired.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAwaitingDecisionBy(Builder $query, User $user): Builder
    {
        return $query
            ->where($query->qualifyColumn('requested_by'), $user->id)
            ->where($query->qualifyColumn('status'), AgentApprovalStatus::Pending->value)
            ->where($query->qualifyColumn('expires_at'), '>', now());
    }

    /**
     * The id of the task the stored action acts on, or null for a kind that acts on no task,
     * such as `create_tasks`.
     */
    public function taskId(): ?int
    {
        return isset($this->action['task']['id']) ? (int) $this->action['task']['id'] : null;
    }

    /**
     * The id of the container a `create_tasks` action adds tasks to, or null for other kinds.
     */
    public function containerId(): ?int
    {
        return isset($this->action['container']['id']) ? (int) $this->action['container']['id'] : null;
    }

    /**
     * The public ids of the tasks this approval created, in the order they were created.
     *
     * @return list<string>
     */
    public function createdTaskPublicIds(): array
    {
        return $this->created_task_public_ids ?? [];
    }

    /**
     * The public ids of the tasks an `update_tasks` approval changes, in its order.
     *
     * @return list<string>
     */
    public function changedTaskPublicIds(): array
    {
        if ($this->kind !== AgentApprovalKind::UpdateTasks) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn (mixed $entry): string => (string) (((array) $entry)['task']['public_id'] ?? ''),
            (array) ($this->action['changes'] ?? []),
        )));
    }

    /**
     * The ids of the approvals waiting for this person's decision, a handful at most, read once
     * so unread counts can skip their approval part when there are none.
     *
     * @return list<int>
     */
    public static function awaitingDecisionIdsFor(User $user): array
    {
        return array_values(static::query()
            ->awaitingDecisionBy($user)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }

    /**
     * Pending, but past its expiry, so it can no longer be approved.
     */
    public function hasLapsed(): bool
    {
        return $this->status === AgentApprovalStatus::Pending && $this->expires_at->isPast();
    }

    /**
     * The status as people see it: a pending approval past its expiry shows as expired
     * before anyone tries to decide it.
     */
    public function displayStatus(): AgentApprovalStatus
    {
        return $this->hasLapsed() ? AgentApprovalStatus::Expired : $this->status;
    }

    /**
     * @return BelongsTo<AiRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(AiRun::class, 'run_id');
    }

    /**
     * The person who started the run. Only they can decide.
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * The agent that proposed it, even when the agent was deleted since.
     *
     * @return BelongsTo<AiAgent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'agent_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
