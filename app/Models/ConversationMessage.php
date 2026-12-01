<?php

namespace App\Models;

use App\Enums\ConversationMessageKind;
use Closure;
use Database\Factories\ConversationMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;

/**
 * A message in a conversation, from a person or an agent. An agent's messages
 * keep the run that sent them, and an approval message keeps its approval.
 *
 * Unread, the one definition: a message is unread for a user when someone else wrote it and
 * either it is new (after the last message they read), or it holds an approval still waiting
 * for their decision (pending, not expired), which stays unread after they have read it. The
 * two parts never overlap, and are counted separately so each uses an index: `newFor` is a
 * range on (conversation_id, id) after the read marker, and `awaitingDecisionAlreadyReadBy`
 * takes the user's few awaiting approval ids (`AiApproval::awaitingDecisionIdsFor`) and keeps
 * their messages at or before the marker. Callers skip the second part when there are no ids.
 *
 * @property int $id
 * @property string $public_id
 * @property int $conversation_id
 * @property int $user_id
 * @property int|null $task_id
 * @property int|null $run_id
 * @property int|null $approval_id
 * @property ConversationMessageKind $kind
 * @property string $body
 * @property Carbon|null $edited_at when its author last edited it
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class ConversationMessage extends Model
{
    /** @use HasFactory<ConversationMessageFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ConversationMessageKind::class,
            'edited_at' => 'datetime',
        ];
    }

    /**
     * Use the opaque public id in route model binding. Message routes are scoped to their
     * conversation, whose own binding already hides it from anyone not taking part.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Whether this user wrote it as a person, so they may edit and delete it. Nobody changes
     * someone else's words, and an agent's messages are never changed.
     */
    public function isEditableBy(User $user): bool
    {
        return (int) $this->user_id === (int) $user->id && $user->isPerson();
    }

    /**
     * Whether it is the conversation's latest message, the one the inbox shows as its preview.
     * A range on the (conversation_id, id) index.
     */
    public function isLatestInConversation(): bool
    {
        return ! self::query()
            ->where('conversation_id', $this->conversation_id)
            ->where('id', '>', $this->id)
            ->exists();
    }

    /**
     * Messages that are new for this user: the first part of the unread definition above.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeNewFor(Builder $query, User $user): Builder
    {
        return $query->whereExists(fn (QueryBuilder $participant) => $participant
            ->selectRaw('1')
            ->from('conversation_participants')
            ->whereColumn('conversation_participants.conversation_id', 'conversation_messages.conversation_id')
            ->where('conversation_participants.user_id', $user->id)
            ->where(self::isNewFor($user)));
    }

    /**
     * The "new" rule, for a query that has both `conversation_messages` and the user's
     * `conversation_participants` row: someone else wrote it, after the last message they read.
     *
     * @return Closure(QueryBuilder|Builder<ConversationParticipant>): void
     */
    public static function isNewFor(User $user): Closure
    {
        return function (QueryBuilder|Builder $new) use ($user): void {
            $new
                ->where('conversation_messages.user_id', '!=', $user->id)
                ->where(fn (QueryBuilder|Builder $afterMarker) => $afterMarker
                    ->whereNull('conversation_participants.last_read_message_id')
                    ->orWhereColumn('conversation_messages.id', '>', 'conversation_participants.last_read_message_id'));
        };
    }

    /**
     * Approval messages still waiting for this user's decision that they have already read:
     * the second part of the unread definition above. The ones after the read marker are
     * already new, so they are left out here.
     *
     * @param  Builder<static>  $query
     * @param  list<int>  $awaitingApprovalIds  from `AiApproval::awaitingDecisionIdsFor($user)`
     * @return Builder<static>
     */
    public function scopeAwaitingDecisionAlreadyReadBy(Builder $query, User $user, array $awaitingApprovalIds): Builder
    {
        return $query
            ->whereIn('conversation_messages.approval_id', $awaitingApprovalIds)
            ->where('conversation_messages.user_id', '!=', $user->id)
            ->whereExists(fn (QueryBuilder $participant) => $participant
                ->selectRaw('1')
                ->from('conversation_participants')
                ->whereColumn('conversation_participants.conversation_id', 'conversation_messages.conversation_id')
                ->where('conversation_participants.user_id', $user->id)
                ->whereColumn('conversation_messages.id', '<=', 'conversation_participants.last_read_message_id'));
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The approval an approval message holds.
     *
     * @return BelongsTo<AiApproval, $this>
     */
    public function approval(): BelongsTo
    {
        return $this->belongsTo(AiApproval::class, 'approval_id');
    }

    /**
     * The task this message is about, if any.
     *
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * @return HasMany<ConversationMessageReaction, $this>
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(ConversationMessageReaction::class, 'message_id');
    }
}
