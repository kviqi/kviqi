<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\StackRole;
use App\Enums\UserKind;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passport\AccessToken;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;

/**
 * @property int $id
 * @property int|null $stack_id
 * @property StackRole $stack_role
 * @property UserKind $kind
 * @property string $name
 * @property string|null $avatar_emoji an agent's or a tool's picture, one emoji; people have none
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property bool $is_admin
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'email_verified_at', 'stack_id', 'stack_role'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_admin' => 'boolean',
            'stack_role' => StackRole::class,
            'kind' => UserKind::class,
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Whether this user belongs to a stack.
     */
    public function hasStack(): bool
    {
        return $this->stack_id !== null;
    }

    /**
     * Whether this user is an administrator within their stack.
     */
    public function isStackAdmin(): bool
    {
        return $this->hasStack() && $this->stack_role === StackRole::Admin;
    }

    /**
     * Whether this user is a guest: someone outside the company who only sees
     * the containers they are a member of. Platform admins are never guests.
     */
    public function isGuest(): bool
    {
        return ! $this->is_admin && $this->hasStack() && $this->stack_role === StackRole::Guest;
    }

    /**
     * Whether a permission of this user's stack role holds. Platform admins and users
     * outside a stack are not limited by a role, so it holds for them. `stack_role` is
     * never null: the column defaults to member, agents' identities included.
     *
     * @param  callable(StackRole): bool  $permission
     */
    private function stackRoleAllows(callable $permission): bool
    {
        if ($this->is_admin || ! $this->hasStack()) {
            return true;
        }

        return $permission($this->stack_role);
    }

    /**
     * Whether stack-visible containers, people and channels are visible to this user.
     */
    public function seesWholeStack(): bool
    {
        return $this->stackRoleAllows(fn (StackRole $role): bool => $role->seesWholeStack());
    }

    /**
     * Whether this user may start, mention, chat with or create agents.
     */
    public function canStartSharedAgents(): bool
    {
        return $this->stackRoleAllows(fn (StackRole $role): bool => $role->canStartSharedAgents());
    }

    /**
     * Whether this user sees the agent runs on the tasks they can see.
     */
    public function seesAgentRuns(): bool
    {
        return $this->stackRoleAllows(fn (StackRole $role): bool => $role->seesAgentRuns());
    }

    /**
     * Whether this user may create, edit or delete containers and change their membership.
     */
    public function canManageContainers(): bool
    {
        return $this->stackRoleAllows(fn (StackRole $role): bool => $role->canManageContainers());
    }

    /**
     * Whether this user may delete the tasks they can see.
     */
    public function canDeleteTasks(): bool
    {
        return $this->stackRoleAllows(fn (StackRole $role): bool => $role->canDeleteTasks());
    }

    /**
     * Whether this user may use routines.
     */
    public function canUseRoutines(): bool
    {
        return $this->stackRoleAllows(fn (StackRole $role): bool => $role->canUseRoutines());
    }

    /**
     * Whether this user may use the stack-wide tools behind the `not.guest` route
     * middleware: agents, routines, runtimes, invites, teams and settings.
     */
    public function canUseStackTools(): bool
    {
        return $this->stackRoleAllows(fn (StackRole $role): bool => $role->canUseStackTools());
    }

    /**
     * Whether this user is the non-login identity of an agent.
     */
    public function isAgent(): bool
    {
        return $this->kind === UserKind::Agent;
    }

    /**
     * Whether this user is the non-login identity of a tool connected to a channel.
     */
    public function isIntegration(): bool
    {
        return $this->kind === UserKind::Integration;
    }

    /**
     * The token this request was made with: a personal API token, an OAuth access token
     * from Passport on the personal MCP server, or a transient one for a session. Passport's
     * guard sets its token through Sanctum's `withAccessToken()`, so both kinds land here.
     *
     * @return PersonalAccessToken|AccessToken<mixed>|TransientToken|null
     */
    public function currentAccessToken(): PersonalAccessToken|AccessToken|TransientToken|null
    {
        return $this->accessToken;
    }

    /**
     * Whether this user is a person who signs in: not an agent and not a tool. A user made
     * without a kind is a person, as the column's default makes them.
     */
    public function isPerson(): bool
    {
        return ! $this->isAgent() && ! $this->isIntegration();
    }

    /**
     * The name an agent reads for this author in a conversation. A connected tool says so, so
     * the agent can tell its messages from people's. Needs `kind` and `name` loaded.
     */
    public function nameForAgents(): string
    {
        return $this->isIntegration() ? "{$this->name} (connected tool)" : $this->name;
    }

    /**
     * Only people.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePeople(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('kind'), UserKind::Human->value);
    }

    /**
     * People and agents: everyone but connected tools, which are never listed, mentioned or assigned.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithoutIntegrations(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('kind'), '!=', UserKind::Integration->value);
    }

    /**
     * The users this person may see in people lists. A guest only sees themselves and the
     * people who share a container with them, and no agents, even ones in their projects;
     * everyone else is unrestricted here.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeKnownTo(Builder $query, User $viewer): Builder
    {
        if ($viewer->seesWholeStack()) {
            return $query;
        }

        return $query
            ->where($query->qualifyColumn('kind'), '!=', UserKind::Agent->value)
            ->where(fn (Builder $known) => $known
                ->whereKey($viewer->id)
                ->orWhereHas('containers', fn (Builder $containers) => $containers
                    ->whereHas('users', fn (Builder $members) => $members->where('users.id', $viewer->id))));
    }

    /**
     * Users with any of these emails, whatever their case.
     *
     * @param  Builder<static>  $query
     * @param  array<int, string>  $emails
     * @return Builder<static>
     */
    public function scopeWhereEmailIn(Builder $query, array $emails): Builder
    {
        return $query->whereIn(
            DB::raw('lower(email)'),
            array_values(array_unique(array_map(mb_strtolower(...), $emails))),
        );
    }

    /**
     * Send the email verification link. Agents and tools have no mailbox.
     */
    public function sendEmailVerificationNotification(): void
    {
        if (! $this->isPerson()) {
            return;
        }

        parent::sendEmailVerificationNotification();
    }

    /**
     * Send the password reset notification. Agents and tools have no mailbox and no password to reset.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        if (! $this->isPerson()) {
            return;
        }

        parent::sendPasswordResetNotification($token);
    }

    /**
     * The agent this user acts for, when it is an agent's identity.
     *
     * @return HasOne<AiAgent, $this>
     */
    public function agent(): HasOne
    {
        return $this->hasOne(AiAgent::class);
    }

    /**
     * The stack this user belongs to.
     *
     * @return BelongsTo<Stack, $this>
     */
    public function stack(): BelongsTo
    {
        return $this->belongsTo(Stack::class);
    }

    /**
     * @return HasMany<StackInvite, $this>
     */
    public function stackInvitesForEmail(): HasMany
    {
        return $this->hasMany(StackInvite::class, 'email', 'email');
    }

    /**
     * Containers this user is assigned to.
     *
     * @return BelongsToMany<Container, $this>
     */
    public function containers(): BelongsToMany
    {
        return $this->belongsToMany(Container::class);
    }

    /**
     * Tasks this user is assigned to.
     *
     * @return BelongsToMany<Task, $this>
     */
    public function assignedTasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_assignees');
    }

    /**
     * Tasks this user is a stakeholder for.
     *
     * @return BelongsToMany<Task, $this>
     */
    public function stakeholderTasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_stakeholders');
    }

    /**
     * Personal todos owned by this user.
     *
     * @return HasMany<Todo, $this>
     */
    public function todos(): HasMany
    {
        return $this->hasMany(Todo::class);
    }

    /**
     * Task comments authored by this user.
     *
     * @return HasMany<TaskComment, $this>
     */
    public function taskComments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    /**
     * Reactions this user left on task comments.
     *
     * @return HasMany<TaskCommentReaction, $this>
     */
    public function taskCommentReactions(): HasMany
    {
        return $this->hasMany(TaskCommentReaction::class);
    }

    /**
     * Standup notes generated for this user.
     *
     * @return HasMany<StandupNote, $this>
     */
    public function standupNotes(): HasMany
    {
        return $this->hasMany(StandupNote::class);
    }
}
