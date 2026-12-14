<?php

namespace App\Models;

use App\Enums\AgentKind;
use App\Enums\RuntimeKind;
use App\Models\Concerns\BelongsToStack;
use Closure;
use Database\Factories\AiAgentFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int $user_id
 * @property int|null $owner_user_id
 * @property int|null $runtime_id
 * @property string|null $tool
 * @property string $name
 * @property AgentKind $kind
 * @property string|null $instructions
 * @property array<int, string> $tools
 * @property string|null $model
 * @property bool $active
 * @property string|null $run_cost_cap_usd the most one run on an API machine may cost, in US dollars; null for `ApiRunLimits::DEFAULT_COST_CAP_USD`
 * @property bool $plan_first a coding agent assigned to a task plans it with the person before it works (`canPlanFirst()`)
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property float|string|null $runs_sum_cost_usd
 * @property bool|null $is_working loaded with `withIsWorking()`
 */
#[Unguarded]
class AiAgent extends Model
{
    /** @use HasFactory<AiAgentFactory> */
    use BelongsToStack, HasFactory, SoftDeletes;

    /**
     * @var array<string, bool>
     */
    protected $attributes = [
        'plan_first' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => AgentKind::class,
            'tools' => 'array',
            'active' => 'boolean',
            'plan_first' => 'boolean',
            'run_cost_cap_usd' => 'decimal:2',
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
     * Agents this person can start: their own and their stack's shared agents, active, on a
     * machine that has not been revoked. Agents can't start agents, so they never set each
     * other off, and connected tools start nothing.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeUsableBy(Builder $query, User $user): Builder
    {
        if (! $user->isPerson() || ! $user->canStartSharedAgents()) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('stack_id', $user->stack_id)
            ->where('active', true)
            ->where(fn (Builder $usable) => $usable
                ->where('owner_user_id', $user->id)
                ->orWhere(fn (Builder $shared) => $shared->shared()))
            ->whereHas('runtime', fn (Builder $runtime) => $runtime->whereNull('revoked_at'));
    }

    /**
     * Agents this person may open: their own, their stack's shared agents and, for a stack
     * admin, every agent in their stack. Platform admins see every agent. Someone who may not
     * use agents, a guest, sees none, not even agents they owned before becoming one: those
     * stay for the stack's admins to manage. `isViewableBy()` is the same rule for one agent.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeViewableBy(Builder $query, User $user): Builder
    {
        if ($user->is_admin) {
            return $query;
        }

        if (! $user->canStartSharedAgents()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(fn (Builder $viewable) => $viewable
            ->where('owner_user_id', $user->id)
            ->when($user->hasStack(), fn (Builder $inStack) => $inStack->orWhere(fn (Builder $stackAgents) => $stackAgents
                ->where('stack_id', $user->stack_id)
                ->unless($user->isStackAdmin(), fn (Builder $member) => $member->shared()))));
    }

    /**
     * Agents on a shared machine, which everyone in the stack can use. `isShared()` is the
     * same rule for one agent.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeShared(Builder $query): Builder
    {
        return $query->whereRelation('runtime', 'is_shared', true);
    }

    /**
     * Whether this person may open the agent, by the same rule as `viewableBy()`. Reads the
     * loaded `runtime`.
     */
    public function isViewableBy(User $user): bool
    {
        if ($user->is_admin) {
            return true;
        }

        if (! $user->canStartSharedAgents()) {
            return false;
        }

        $inStack = $user->hasStack() && (int) $this->stack_id === (int) $user->stack_id;

        return (int) $this->owner_user_id === (int) $user->id
            || ($inStack && ($user->isStackAdmin() || $this->isShared()));
    }

    /**
     * A shared agent runs on one of its stack's shared machines, so everyone in the stack can
     * start it. It belongs to the stack, so it has no owner. Reads the loaded `runtime`.
     */
    public function isShared(): bool
    {
        return $this->runtime->is_shared ?? false;
    }

    /**
     * Whether the agent can plan a task before it works on it: a coding agent, except on Cursor
     * Cloud, which always works. Reads the loaded `runtime`, if loaded.
     */
    public function canPlanFirst(): bool
    {
        if ($this->kind !== AgentKind::Coding) {
            return false;
        }

        $runtimeKind = $this->relationLoaded('runtime')
            ? $this->runtime?->kind
            : AiRuntime::withoutGlobalScopes()->whereKey($this->runtime_id)->value('kind');

        return $runtimeKind !== RuntimeKind::CursorCloud;
    }

    /**
     * Load `is_working`: whether one of the agent's runs is queued or running.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithIsWorking(Builder $query): Builder
    {
        return $query->withExists(self::isWorkingRelation());
    }

    /**
     * Load `is_working` on this agent, by the same rule as `withIsWorking()`.
     */
    public function loadIsWorking(): static
    {
        return $this->loadExists(self::isWorkingRelation());
    }

    /**
     * @return array<string, Closure(Builder<AiRun>): Builder<AiRun>>
     */
    private static function isWorkingRelation(): array
    {
        return ['runs as is_working' => fn (Builder $runs): Builder => $runs->mergeConstraintsFrom(AiRun::query()->active())];
    }

    /**
     * Whether this person can start the agent now, by the same rule as `usableBy()`. Reads the
     * loaded `runtime`.
     */
    public function isUsableBy(User $user): bool
    {
        return $user->isPerson()
            && (int) $this->stack_id === (int) $user->stack_id
            && ((int) $this->owner_user_id === (int) $user->id || $this->isShared())
            && $this->active
            && $this->runtime !== null
            && $this->runtime->revoked_at === null;
    }

    /**
     * The person this agent belongs to. It runs on their machine with their tools. A shared
     * agent has none.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /**
     * The machine this agent runs on.
     *
     * @return BelongsTo<AiRuntime, $this>
     */
    public function runtime(): BelongsTo
    {
        return $this->belongsTo(AiRuntime::class, 'runtime_id');
    }

    /**
     * @return HasMany<AiRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(AiRun::class, 'agent_id');
    }

    /**
     * The non-login user that acts for this agent.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
