<?php

namespace App\Models;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Enums\ConversationKind;
use App\Enums\ConversationVisibility;
use App\Models\Concerns\BelongsToStack;
use Closure;
use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Messages between people and agents. A direct conversation is one per pair of users, keyed by
 * `pair_key`: it is where an agent's messages, questions and follow-ups reach the person, or where
 * two people message each other. A chat is an invite-only group with a title, the person who
 * started it, and its own context, so there can be several with the same agent. A channel has a
 * name (in `title`), a description, is public or private, and can have connected tools.
 *
 * @property int $id
 * @property string $public_id
 * @property int $stack_id
 * @property int|null $container_id the container it belongs to: for a channel, the project whose Chat tab
 *                                  shows it; for a chat, the project, sprint or list whose task page and
 *                                  chat panel show it (a project's also on its Ask tab), which keeps it out
 *                                  of the Chat sidebar
 * @property ConversationKind $kind
 * @property string|null $pair_key
 * @property string|null $title a chat's title or a channel's name, null for a direct conversation
 * @property ConversationVisibility|null $visibility a channel's, null for anything else
 * @property string|null $description a channel's description
 * @property int|null $created_by the person who started a chat or channel
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property int|null $unread_count new messages, loaded by `BuildConversationData::withSummary()`
 * @property int|null $tool_count connected tools, loaded by `BuildConversationData::withSummary()`
 * @property int|null $awaiting_decision_count approvals already read but still waiting for a decision, loaded with it
 * @property int|null $attached_task_count the tasks a chat is about, loaded by `BuildConversationData::withSummary()`
 */
#[Unguarded]
class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use BelongsToStack, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ConversationKind::class,
            'visibility' => ConversationVisibility::class,
        ];
    }

    public function isDirect(): bool
    {
        return $this->kind === ConversationKind::Direct;
    }

    public function isChat(): bool
    {
        return $this->kind === ConversationKind::Chat;
    }

    public function isChannel(): bool
    {
        return $this->kind === ConversationKind::Channel;
    }

    /**
     * A chat or a channel: people can be added to it, removed from it, and leave it.
     */
    public function isGroup(): bool
    {
        return $this->kind->isGroup();
    }

    /**
     * Whether this person may manage the chat or channel: remove members, and change a channel
     * and its tools. Its creator, the stack's admins and platform admins may.
     */
    public function isManageableBy(User $user): bool
    {
        return $this->isGroup()
            && $user->isPerson()
            && ($user->is_admin
                || (int) $this->created_by === (int) $user->id
                || ($user->isStackAdmin() && (int) $user->stack_id === (int) $this->stack_id));
    }

    /**
     * The key that keeps one conversation per pair of users, whichever side starts it.
     */
    public static function pairKey(User $first, User $second): string
    {
        $ids = [(int) $first->id, (int) $second->id];
        sort($ids);

        return implode(':', $ids);
    }

    /**
     * Use the opaque public id in route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Resolve only a conversation the signed-in user takes part in. There is no admin
     * bypass: nobody else can read a conversation, so others get a 404.
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        $conversation = static::query()
            ->where('public_id', $value)
            ->withParticipant($user)
            ->first();

        return $conversation instanceof static ? $conversation : null;
    }

    /**
     * Conversations this user takes part in. A guest takes part in a chat or channel only while
     * they can see its project, so one made a guest, or taken off a project, loses it at once,
     * before `LeaveConversationsOutsideProjects` removes them.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithParticipant(Builder $query, User $user): Builder
    {
        return $query
            ->whereHas('participants', fn (Builder $participants) => $participants->where('user_id', $user->id))
            ->when($user->isGuest(), fn (Builder $guestQuery) => $guestQuery->where(fn (Builder $visible) => $visible
                ->whereNot(fn (Builder $kinds) => $kinds->groups())
                ->orWhereHas('container', fn (Builder $containers) => app(ContainerViewer::class)->restrict($containers, $user))));
    }

    /**
     * What the Chat sidebar lists: everything but chats that belong to a container, which its task
     * page, its Ask tab and the person's chats with each agent show instead.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOutsideContainers(Builder $query): Builder
    {
        return $query->where(fn (Builder $outside) => $outside
            ->where($query->qualifyColumn('kind'), '!=', ConversationKind::Chat->value)
            ->orWhereNull($query->qualifyColumn('container_id')));
    }

    /**
     * Chats and channels.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeGroups(Builder $query): Builder
    {
        return $query->whereIn($query->qualifyColumn('kind'), array_map(
            fn (ConversationKind $kind): string => $kind->value,
            ConversationKind::groups(),
        ));
    }

    /**
     * How many people are in it, not counting agents.
     */
    public function peopleCount(): int
    {
        return $this->countParticipants(fn (User $user): bool => $user->isPerson(), 'people');
    }

    /**
     * How many agents are in it.
     */
    public function agentCount(): int
    {
        return $this->countParticipants(fn (User $user): bool => $user->isAgent(), 'agents');
    }

    /**
     * Whether it is a channel or has more than one person in it, so it isn't one person's own chat.
     *
     * @param  int|null  $peopleCount  the people in it, when the caller has counted them already
     */
    public function isShared(?int $peopleCount = null): bool
    {
        return $this->isChannel() || ($peopleCount ?? $this->peopleCount()) > 1;
    }

    /**
     * Whether agents in it start only when tagged with `@`: when it is shared, or has more than one
     * agent, so a message to one agent isn't answered by all of them.
     *
     * @param  int|null  $peopleCount  the people in it, when the caller has counted them already
     * @param  int|null  $agentCount  the agents in it, when the caller has counted them already
     */
    public function agentsStartOnTag(?int $peopleCount = null, ?int $agentCount = null): bool
    {
        return $this->isShared($peopleCount) || ($agentCount ?? $this->agentCount()) > 1;
    }

    /**
     * How many participants `$matches`. Reads the loaded `participants` and their `user` when they
     * are loaded, else counts with the participants' `$scope`.
     *
     * @param  Closure(User): bool  $matches
     * @param  'people'|'agents'  $scope
     */
    private function countParticipants(Closure $matches, string $scope): int
    {
        if ($this->relationLoaded('participants')) {
            return $this->participants
                ->filter(fn (ConversationParticipant $participant): bool => $participant->user !== null && $matches($participant->user))
                ->count();
        }

        return $this->participants()->{$scope}()->count();
    }

    /**
     * Whether the user takes part in it, as `withParticipant()` decides.
     */
    public function hasParticipant(User $user): bool
    {
        return static::query()->withoutGlobalScope('stack')->whereKey($this->getKey())->withParticipant($user)->exists();
    }

    /**
     * The container it belongs to: a channel's project, or a chat's project, sprint or list.
     *
     * @return BelongsTo<Container, $this>
     */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    /**
     * The tasks a chat is about (`StartChat`, `StartTasksChat`, `UpdateChatTasks`). A run answering
     * in the chat sees them and may reach and change them (`AiRun::attachedTaskIds()`).
     *
     * @return BelongsToMany<Task, $this>
     */
    public function attachedTasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'conversation_attached_tasks');
    }

    /**
     * @return HasMany<ConversationParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    /**
     * @return HasMany<ConversationMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class);
    }

    /**
     * The runs that answer in this conversation.
     *
     * @return HasMany<AiRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(AiRun::class);
    }

    /**
     * The tools connected to this channel.
     *
     * @return HasMany<ConversationIntegration, $this>
     */
    public function integrations(): HasMany
    {
        return $this->hasMany(ConversationIntegration::class);
    }

    /**
     * @return HasOne<ConversationMessage, $this>
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(ConversationMessage::class)->latestOfMany();
    }
}
