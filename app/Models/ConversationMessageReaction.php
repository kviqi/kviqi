<?php

namespace App\Models;

use Database\Factories\ConversationMessageReactionFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A person's emoji reaction to a conversation message. A person can react with several
 * different emoji, but with each one only once.
 *
 * @property int $id
 * @property int $message_id
 * @property int $user_id
 * @property string $emoji
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Unguarded]
class ConversationMessageReaction extends Model
{
    /** @use HasFactory<ConversationMessageReactionFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<ConversationMessage, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(ConversationMessage::class, 'message_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
