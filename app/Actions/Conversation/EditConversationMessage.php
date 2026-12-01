<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\EditConversationMessageData;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Conversation\Helpers\RefreshQueuedConversationRuns;
use App\Models\ConversationMessage;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class EditConversationMessage
{
    public function __construct(
        private readonly RefreshQueuedConversationRuns $refreshQueuedConversationRuns,
        private readonly BroadcastConversationChange $broadcastConversationChange,
    ) {}

    /**
     * Change the text of a person's own message, and mark it edited. The same text again changes
     * nothing. Editing is not activity, so the conversation keeps its place in the inbox and no
     * agent starts; a run still queued in it gets the edited conversation. Only an edit of the
     * latest message, which the inbox shows as its preview, refreshes the inbox. The author check is
     * repeated here because platform admins pass the policy through `Gate::before`.
     *
     * @param  ConversationMessage  $message  with its `conversation` loaded
     *
     * @throws AuthorizationException when the message is not the person's own
     */
    public function handle(User $person, ConversationMessage $message, EditConversationMessageData $data): ConversationMessage
    {
        if (! $message->isEditableBy($person)) {
            throw new AuthorizationException('You can only change your own messages.');
        }

        if ($message->body !== $data->body) {
            $message->update([
                'body' => $data->body,
                'edited_at' => now(),
            ]);

            $this->refreshQueuedConversationRuns->handle($message->conversation);

            $this->broadcastConversationChange->handle(
                $message->conversation,
                $message->isLatestInConversation() ? BroadcastConversationChange::CONVERSATION : BroadcastConversationChange::MESSAGES,
            );
        }

        return $message;
    }
}
