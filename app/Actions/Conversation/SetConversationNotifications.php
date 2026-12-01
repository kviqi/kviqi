<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\SetConversationNotificationsData;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;

class SetConversationNotifications
{
    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Choose which new messages in the conversation pop up for this person. Someone who
     * is not in it has nothing to change.
     */
    public function handle(User $user, Conversation $conversation, SetConversationNotificationsData $data): void
    {
        $updated = ConversationParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->update(['notifications' => $data->notifications]);

        if ($updated > 0) {
            $this->broadcastUserChange->handle($user->id, 'conversation', $conversation->public_id);
        }
    }
}
