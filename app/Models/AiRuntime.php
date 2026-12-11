<?php

namespace App\Models;

use App\Casts\LenientEncrypted;
use App\Enums\AiProvider;
use App\Enums\RuntimeKind;
use App\Models\Concerns\BelongsToStack;
use Database\Factories\AiRuntimeFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A paired daemon that can accept agent runs.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int $owner_user_id
 * @property bool $is_shared
 * @property string $name
 * @property RuntimeKind $kind a machine, a service such as Cursor Cloud that kviqi's server works with, or a model's API
 * @property string|null $provider_key the service's API key, for a hosted runtime
 * @property string|null $token_hash the daemon's token, hashed; null for a hosted runtime
 * @property array<string, mixed>|null $capabilities what a daemon reported; for an API runtime its tool, with the provider, and `default_model`
 * @property int|null $protocol_version
 * @property string|null $daemon_version
 * @property Carbon|null $last_seen_at
 * @property Carbon|null $revoked_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Hidden(['token_hash', 'provider_key'])]
#[Unguarded]
class AiRuntime extends Model
{
    /** @use HasFactory<AiRuntimeFactory> */
    use BelongsToStack, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capabilities' => 'array',
            'kind' => RuntimeKind::class,
            'provider_key' => LenientEncrypted::class,
            'is_shared' => 'boolean',
            'last_seen_at' => 'datetime',
            'revoked_at' => 'datetime',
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
     * Machines this person can put agents on: their own personal machines and, for a stack
     * admin, their stack's shared machines.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeUsableBy(Builder $query, User $user): Builder
    {
        return $query
            ->whereNull('revoked_at')
            ->where(fn (Builder $usable) => $usable
                ->where(['owner_user_id' => $user->id, 'is_shared' => false])
                ->when($user->isStackAdmin(), fn (Builder $stackAdmin) => $stackAdmin
                    ->orWhere(['stack_id' => $user->stack_id, 'is_shared' => true])));
    }

    /**
     * Machines this person can see: their own and every shared machine in their stack. Stack
     * admins see every machine in their stack.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query
            ->where('stack_id', $user->stack_id)
            ->when(! $user->isStackAdmin(), fn (Builder $member) => $member->where(fn (Builder $visible) => $visible
                ->where('owner_user_id', $user->id)
                ->orWhere('is_shared', true)));
    }

    /**
     * The tools this runtime found installed, as last reported by its daemon.
     *
     * @return list<array{id: string, version: string|null, provider?: string|null}>
     */
    public function tools(): array
    {
        return array_values($this->capabilities['tools'] ?? []);
    }

    /**
     * Tools whose terms don't let one person's plan do anyone else's work, so they run only
     * personal agents on their owner's own machine: Antigravity signs in with a personal
     * Google AI plan.
     */
    private const PERSONAL_TOOLS = ['antigravity'];

    /**
     * The tools found here that this runtime still can't run: personal tools on a shared machine.
     *
     * @return list<string>
     */
    public function unavailableTools(): array
    {
        if (! $this->is_shared) {
            return [];
        }

        return array_values(array_intersect(array_column($this->tools(), 'id'), self::PERSONAL_TOOLS));
    }

    public function hasTool(string $tool): bool
    {
        return in_array($tool, array_column($this->tools(), 'id'), true);
    }

    /**
     * The provider an API runtime calls, or null for any other runtime.
     */
    public function apiProvider(): ?AiProvider
    {
        return $this->kind === RuntimeKind::Api ? AiProvider::tryFrom((string) ($this->tools()[0]['provider'] ?? '')) : null;
    }

    /**
     * The model an API runtime's agents use when they don't name one.
     */
    public function defaultModel(): ?string
    {
        $model = $this->capabilities['default_model'] ?? null;

        return is_string($model) && $model !== '' ? $model : null;
    }

    /**
     * Whether the machine's kviqi reported `$version` or later. A runtime that never said is older.
     */
    public function runsAtLeast(string $version): bool
    {
        $running = $this->daemon_version;

        return is_string($running) && preg_match('/^\d+\.\d+\.\d+/', $running) === 1
            && version_compare($running, $version, '>=');
    }

    /**
     * An idle daemon syncs every 30 seconds, so a longer silence means it is off.
     */
    public function isOnline(): bool
    {
        if ($this->kind->isHosted()) {
            return true;
        }

        return $this->last_seen_at !== null && $this->last_seen_at->gt(now()->subSeconds(90));
    }

    /**
     * The person whose machine this runtime is on.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }
}
