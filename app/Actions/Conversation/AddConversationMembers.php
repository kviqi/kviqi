<?php

namespace App\Actions\Conversation;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Actions\Conversation\Data\AddConversationMembersData;
use App\Actions\Conversation\Helpers\AddParticipants;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AddConversationMembers
{
    public function __construct(
        private readonly AddParticipants $addParticipants,
        private readonly ContainerViewer $containerViewer,
    ) {}

    /**
     * Add people from the conversation's stack to a chat or channel. Only people: agents are
     * added by their owners, and tools are never members. Adding someone already in it changes
     * nothing. What was posted before counts as read for the people added. Everyone in it, the
     * people added too, gets a hint.
     *
     * A guest can only be added to a chat or channel of a project they are a member of, the
     * same rule `LeaveConversationsOutsideProjects` applies when someone becomes a guest.
     *
     * @throws ValidationException when the conversation is a direct one, or an email is not a person in the stack who may join it
     */
    public function handle(User $person, Conversation $conversation, AddConversationMembersData $data): Conversation
    {
        if (! $conversation->isGroup()) {
            throw ValidationException::withMessages([
                'emails' => ['People can only be added to a chat or a channel.'],
            ]);
        }

        $people = User::query()
            ->where('stack_id', $conversation->stack_id)
            ->people()
            ->knownTo($person)
            ->whereEmailIn($data->emails)
            ->get();

        if ($people->count() !== count(array_unique(array_map(mb_strtolower(...), $data->emails)))) {
            throw ValidationException::withMessages([
                'emails' => ['Only people in this workspace can be added.'],
            ]);
        }

        $container = $conversation->container_id === null ? null : $conversation->container()->withoutGlobalScope('stack')->first();

        if ($people->contains(fn (User $user): bool => ! $user->seesWholeStack()
            && ($container === null || ! $this->containerViewer->allows($user, $container)))) {
            throw ValidationException::withMessages([
                'emails' => ['Guests can only be added to chats and channels of their projects.'],
            ]);
        }

        $this->addParticipants->handle(
            $conversation,
            $people->map(fn (User $user): int => (int) $user->id)->all(),
            markEarlierMessagesRead: true,
        );

        return $conversation;
    }
}
