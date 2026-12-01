<?php

namespace App\Actions\Conversation;

use App\Actions\Realtime\BroadcastUserChange;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class MarkConversationRead
{
    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Mark everything in the conversation as read by this participant, up to its newest
     * message. Only when something is unread, and only then do their other tabs get a hint,
     * so a reload with nothing new doesn't set two open tabs reloading each other. Posting
     * your own message already moves your marker, so being behind means someone else wrote.
     */
    public function handle(User $user, Conversation $conversation): void
    {
        $newestMessageId = ConversationMessage::query()
            ->where('conversation_id', $conversation->id)
            ->max('id');

        if ($newestMessageId === null) {
            return;
        }

        $updated = ConversationParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->where(fn (Builder $participant) => $participant
                ->whereNull('last_read_message_id')
                ->orWhere('last_read_message_id', '<', $newestMessageId))
            ->update(['last_read_message_id' => $newestMessageId]);

        if ($updated > 0) {
            $this->broadcastUserChange->handle($user->id, 'conversation', $conversation->public_id);
        }
    }
}
