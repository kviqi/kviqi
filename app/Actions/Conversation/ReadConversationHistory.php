<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\ConversationHistoryData;
use App\Actions\Conversation\Data\ConversationHistoryMessageData;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use Illuminate\Validation\ValidationException;

class ReadConversationHistory
{
    /**
     * The most messages one page holds.
     */
    public const int MAX_LIMIT = 50;

    /**
     * How many messages a page holds when the caller does not say.
     */
    public const int DEFAULT_LIMIT = 20;

    /**
     * One page of a conversation's messages, newest first, older than the message `before` names
     * when it is given, else starting from the newest. It reads on the (conversation_id, id) index.
     *
     * @throws ValidationException when `before` names no message in this conversation
     */
    public function handle(Conversation $conversation, ?string $before = null, int $limit = self::DEFAULT_LIMIT): ConversationHistoryData
    {
        $beforeId = null;

        if ($before !== null) {
            $beforeId = ConversationMessage::query()
                ->where('conversation_id', $conversation->id)
                ->where('public_id', $before)
                ->value('id');

            if ($beforeId === null) {
                throw ValidationException::withMessages([
                    'before' => ["No message {$before} is in this conversation."],
                ]);
            }
        }

        $limit = max(1, min($limit, self::MAX_LIMIT));

        $messages = ConversationMessage::query()
            ->with('author:id,name,kind')
            ->where('conversation_id', $conversation->id)
            ->when($beforeId !== null, fn ($older) => $older->where('id', '<', $beforeId))
            ->orderByDesc('id')
            ->limit($limit + 1)
            ->get(['id', 'public_id', 'user_id', 'body', 'created_at']);

        return new ConversationHistoryData(
            messages: $messages
                ->take($limit)
                ->map(fn (ConversationMessage $message): ConversationHistoryMessageData => ConversationHistoryMessageData::fromModel($message))
                ->values()
                ->all(),
            has_more: $messages->count() > $limit,
        );
    }
}
