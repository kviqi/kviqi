<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\ConversationPersonData;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Conversation\Helpers\RemovePersonFromConversation;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class RemoveConversationMember
{
    public function __construct(
        private readonly RemovePersonFromConversation $removePersonFromConversation,
        private readonly BroadcastConversationChange $broadcastConversationChange,
    ) {}

    /**
     * Remove a person from a chat or channel, with their agents, as leaving does. Only its creator
     * and stack admins may. Removing yourself is leaving, which `LeaveChat` does. Everyone who was
     * in it, the person removed too, gets a hint.
     *
     * @throws AuthorizationException when the actor is neither the creator nor a stack admin
     * @throws ValidationException when the conversation is a direct one, or the email is not a person in it
     */
    public function handle(User $actor, Conversation $conversation, ConversationPersonData $data): void
    {
        if (! $conversation->isGroup()) {
            throw ValidationException::withMessages([
                'email' => ['People can only be removed from a chat or a channel.'],
            ]);
        }

        if (! $conversation->isManageableBy($actor)) {
            throw new AuthorizationException('Only the creator and stack admins can remove people.');
        }

        $member = User::query()
            ->people()
            ->whereEmailIn([$data->email])
            ->whereIn('id', $conversation->participants()->select('user_id'))
            ->first();

        if ($member === null) {
            throw ValidationException::withMessages([
                'email' => ['That person is not in this conversation.'],
            ]);
        }

        if ((int) $member->id === (int) $actor->id) {
            throw ValidationException::withMessages([
                'email' => ['Leave the conversation instead of removing yourself.'],
            ]);
        }

        $peopleBefore = $this->broadcastConversationChange->peopleIn($conversation);

        $this->removePersonFromConversation->handle($member, $conversation);

        $this->broadcastConversationChange->toPeople($conversation, $peopleBefore);
    }
}
