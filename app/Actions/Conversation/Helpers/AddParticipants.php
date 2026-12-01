<?php

namespace App\Actions\Conversation\Helpers;

use App\Models\Conversation;
use App\Models\ConversationParticipant;

/**
 * Puts users into a conversation. Anyone already in it stays as they are, so it is safe when two
 * callers race.
 */
class AddParticipants
{
    public function __construct(
        private readonly BroadcastConversationChange $broadcastConversationChange,
    ) {}

    /**
     * Add the users, and when anyone was added, give everyone in it, the people added too, a hint.
     *
     * @param  array<int, int>  $userIds
     * @param  bool  $markEarlierMessagesRead  whether what was posted before counts as read for them
     * @return int how many were added
     */
    public function handle(Conversation $conversation, array $userIds, bool $markEarlierMessagesRead = false): int
    {
        $added = $this->insert($conversation, $userIds, $markEarlierMessagesRead);

        if ($added > 0) {
            $this->broadcastConversationChange->handle($conversation);
        }

        return $added;
    }

    /**
     * Add the users without telling anyone, for a conversation being created, whose caller tells
     * its people once it is committed.
     *
     * @param  array<int, int>  $userIds
     * @param  bool  $markEarlierMessagesRead  whether what was posted before counts as read for them
     * @return int how many were added
     */
    public function insert(Conversation $conversation, array $userIds, bool $markEarlierMessagesRead = false): int
    {
        if ($userIds === []) {
            return 0;
        }

        $now = now();
        $lastReadMessageId = $markEarlierMessagesRead ? $conversation->messages()->max('id') : null;

        return ConversationParticipant::query()->insertOrIgnore(array_map(fn (int $userId): array => [
            'conversation_id' => $conversation->id,
            'user_id' => $userId,
            'last_read_message_id' => $lastReadMessageId,
            'created_at' => $now,
            'updated_at' => $now,
        ], array_values(array_unique($userIds))));
    }
}
