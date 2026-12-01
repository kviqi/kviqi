<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Conversation\Helpers\RemovePersonFromConversation;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class LeaveChat
{
    public function __construct(
        private readonly RemovePersonFromConversation $removePersonFromConversation,
        private readonly BroadcastConversationChange $broadcastConversationChange,
    ) {}

    /**
     * Take a person out of a chat or channel, and their agents with them, as
     * `RemovePersonFromConversation` describes. When no person is left, it is deleted, and nobody
     * is told, so the leaver's other tabs don't reload a conversation that is gone. Otherwise
     * everyone who was in it, the leaver too, gets a hint.
     *
     * @throws ValidationException when the conversation is a direct one, which stays
     */
    public function handle(User $person, Conversation $conversation): void
    {
        if (! $conversation->isGroup()) {
            throw ValidationException::withMessages([
                'conversation' => ['Only a chat or a channel can be left.'],
            ]);
        }

        $peopleBefore = $this->broadcastConversationChange->peopleIn($conversation);

        if ($this->removePersonFromConversation->handle($person, $conversation)) {
            return;
        }

        $this->broadcastConversationChange->toPeople($conversation, $peopleBefore);
    }
}
