<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\ToggleMessageReactionData;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Models\ConversationMessage;
use App\Models\ConversationMessageReaction;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;

class ToggleMessageReaction
{
    public function __construct(
        private readonly BroadcastConversationChange $broadcastConversationChange,
    ) {}

    /**
     * Add the person's reaction with this emoji to a message, or take it away when they already
     * reacted with it. A person can react with several different emoji. Reacting is not activity:
     * the conversation keeps its place in the inbox, nobody's unread count moves, and no agent
     * starts. Two clicks racing to add the same emoji leave one reaction, through the unique index.
     * Agents don't react: `ConversationMessagePolicy::react` refuses them, and they are never
     * platform admins who pass it through `Gate::before`.
     *
     * @param  ConversationMessage  $message  with its `conversation` loaded
     *
     * @throws ModelNotFoundException when the message is deleted while the reaction is saved
     */
    public function handle(User $person, ConversationMessage $message, ToggleMessageReactionData $data): ConversationMessage
    {
        $removed = ConversationMessageReaction::query()
            ->where('message_id', $message->id)
            ->where('user_id', $person->id)
            ->where('emoji', $data->emoji)
            ->delete();

        if ($removed === 0) {
            $this->addReaction($person, $message, $data->emoji);
        }

        $this->broadcastConversationChange->handle($message->conversation, BroadcastConversationChange::MESSAGES);

        return $message;
    }

    /**
     * Save the reaction. A message deleted a moment before fails the insert on its foreign key,
     * which is the same as reacting to a message that is gone.
     *
     * @throws ModelNotFoundException when the message no longer exists
     */
    private function addReaction(User $person, ConversationMessage $message, string $emoji): void
    {
        $now = now();

        try {
            ConversationMessageReaction::query()->insertOrIgnore([
                'message_id' => $message->id,
                'user_id' => $person->id,
                'emoji' => $emoji,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (QueryException $exception) {
            if (ConversationMessage::query()->whereKey($message->id)->exists()) {
                throw $exception;
            }

            throw (new ModelNotFoundException)->setModel(ConversationMessage::class, [$message->public_id]);
        }
    }
}
