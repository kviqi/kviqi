<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\ConversationMessageData;
use App\Actions\Conversation\Data\ConversationThreadData;
use App\Actions\Conversation\Helpers\BuildConversationData;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\User;

class GetConversation
{
    /**
     * How many of the latest messages a conversation shows.
     */
    public const int MESSAGE_LIMIT = 200;

    public function __construct(
        private readonly MarkConversationRead $markConversationRead,
        private readonly BuildConversationData $buildConversationData,
    ) {}

    /**
     * One conversation with its latest messages, oldest first. Opening it marks it as read
     * first, so its summary's unread count is only its approvals still waiting for a decision
     * (the second part of the unread definition on `ConversationMessage`).
     */
    public function handle(User $user, Conversation $conversation): ConversationThreadData
    {
        $this->markConversationRead->handle($user, $conversation);

        return new ConversationThreadData(
            conversation: $this->buildConversationData->summaryOf($conversation, $user),
            messages: $this->latestMessages($user, $conversation),
        );
    }

    /**
     * The conversation's latest messages, oldest first, without marking anything read: for a
     * refresh of messages already there, such as a new reaction or an edit.
     *
     * @return list<ConversationMessageData>
     */
    public function latestMessages(User $user, Conversation $conversation): array
    {
        return $this->buildConversationData->messages(
            ConversationMessage::query()
                ->with(['author:'.BuildConversationData::USER_COLUMNS, 'task.status', 'approval'])
                ->where('conversation_id', $conversation->id)
                ->orderByDesc('id')
                ->limit(self::MESSAGE_LIMIT)
                ->get()
                ->reverse()
                ->values()
                ->each->setRelation('conversation', $conversation),
            $user,
        );
    }
}
