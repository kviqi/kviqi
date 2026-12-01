<?php

namespace App\Models;

use App\Enums\ConversationNotifications;
use App\Enums\UserKind;
use Database\Factories\ConversationParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A person or agent user taking part in a conversation.
 *
 * @property int $id
 * @property int $conversation_id
 * @property int $user_id
 * @property int|null $last_read_message_id
 * @property ConversationNotifications $notifications which new messages pop up for this person
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class ConversationParticipant extends Model
{
    /** @use HasFactory<ConversationParticipantFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'notifications' => ConversationNotifications::class,
        ];
    }

    /**
     * Participants who are people, not agents.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePeople(Builder $query): Builder
    {
        return $query->whereHas('user', fn (Builder $user) => $user->where('kind', UserKind::Human->value));
    }

    /**
     * Participants who are agents.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAgents(Builder $query): Builder
    {
        return $query->whereHas('user', fn (Builder $user) => $user->where('kind', UserKind::Agent->value));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
