<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Conversation\Helpers\RefreshQueuedConversationRuns;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class DeleteConversationMessage
{
    public function __construct(
        private readonly RefreshQueuedConversationRuns $refreshQueuedConversationRuns,
        private readonly BroadcastConversationChange $broadcastConversationChange,
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Delete a person's own message. Its reactions go with it, and todos made from it lose their
     * link but stay. A read marker on it moves back to the message before, so it does not fall to
     * null and make the whole conversation unread. No agent starts; a run still queued in the
     * conversation gets it without the message. Only deleting the latest message, which the inbox
     * shows as its preview, refreshes the inbox. The author check is repeated here because
     * platform admins pass the policy through `Gate::before`.
     *
     * @param  ConversationMessage  $message  with its `conversation` loaded
     *
     * @throws AuthorizationException when the message is not the person's own
     */
    public function handle(User $person, ConversationMessage $message): void
    {
        if (! $message->isEditableBy($person)) {
            throw new AuthorizationException('You can only change your own messages.');
        }

        $conversation = $message->conversation;
        $wasLatest = $message->isLatestInConversation();

        /** @var array<string, int> $linkedTodoOwners */
        $linkedTodoOwners = Todo::query()
            ->where('conversation_message_id', $message->id)
            ->pluck('user_id', 'public_id')
            ->map(fn (mixed $userId): int => (int) $userId)
            ->all();

        DB::transaction(function () use ($message): void {
            $previousMessageId = ConversationMessage::query()
                ->where('conversation_id', $message->conversation_id)
                ->where('id', '<', $message->id)
                ->max('id');

            ConversationParticipant::query()
                ->where('conversation_id', $message->conversation_id)
                ->where('last_read_message_id', $message->id)
                ->update(['last_read_message_id' => $previousMessageId]);

            $message->delete();
        });

        $this->refreshQueuedConversationRuns->handle($conversation);

        $this->broadcastConversationChange->handle(
            $conversation,
            $wasLatest ? BroadcastConversationChange::CONVERSATION : BroadcastConversationChange::MESSAGES,
        );

        foreach ($linkedTodoOwners as $todoPublicId => $userId) {
            $this->broadcastUserChange->handle($userId, 'todo', (string) $todoPublicId);
        }
    }
}
