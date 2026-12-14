<?php

namespace App\Actions\Conversation\Helpers;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who an agent's message goes to besides the person its run works for: a chat or channel that
 * person is in, or another person in their stack. Used when a run sends or proposes a message,
 * again when the proposal is approved, and for where a routine's answer goes.
 */
class ResolveMessageRecipient
{
    public function __construct(
        private readonly FindOrCreateDirectConversation $findOrCreateDirectConversation,
    ) {}

    /**
     * The recipient a tool call names: a chat or channel by id, or a person by email. Null when
     * it names neither, or names the person the run works for or the agent itself.
     *
     * @throws AuthorizationException when the chat or person is out of reach
     */
    public function named(User $requester, User $agentUser, ?string $conversationPublicId, ?string $personEmail): Conversation|User|null
    {
        if (filled($conversationPublicId)) {
            return $this->conversation($requester, (string) $conversationPublicId)
                ?? throw new AuthorizationException('The person you work for is not in a chat or channel with that id.');
        }

        if (! filled($personEmail)) {
            return null;
        }

        $person = $this->people($requester)->where('email', $personEmail)->first()
            ?? throw new AuthorizationException('Nobody with that email is in this workspace.');

        return $person->is($requester) || $person->is($agentUser) ? null : $person;
    }

    /**
     * A chat or channel in the person's stack that they are in.
     */
    public function conversation(User $person, string $publicId): ?Conversation
    {
        return Conversation::query()
            ->withoutGlobalScope('stack')
            ->where('public_id', $publicId)
            ->where('stack_id', $person->stack_id)
            ->groups()
            ->withParticipant($person)
            ->first();
    }

    /**
     * The recipient as an approval's action keeps it.
     *
     * @return array{kind: string, id: int, name: string}
     */
    public function toStored(Conversation|User $to): array
    {
        return $to instanceof Conversation
            ? ['kind' => 'conversation', 'id' => (int) $to->id, 'name' => (string) $to->title]
            : ['kind' => 'person', 'id' => (int) $to->id, 'name' => $to->name];
    }

    /**
     * A stored recipient, checked again: the chat while the person is still in it, or the
     * other person while they are still in the stack.
     *
     * @param  array<string, mixed>  $stored
     *
     * @throws AuthorizationException
     */
    public function fromStored(User $requester, array $stored): Conversation|User
    {
        if (($stored['kind'] ?? null) === 'conversation') {
            return Conversation::query()
                ->withoutGlobalScope('stack')
                ->whereKey((int) $stored['id'])
                ->where('stack_id', $requester->stack_id)
                ->groups()
                ->withParticipant($requester)
                ->first()
                ?? throw new AuthorizationException('You are no longer in that chat.');
        }

        return $this->people($requester)->whereKey((int) ($stored['id'] ?? 0))->first()
            ?? throw new AuthorizationException('That person is no longer in your workspace.');
    }

    /**
     * Where a message to the recipient is posted: the chat, or the person's conversation with the agent.
     */
    public function conversationFor(Conversation|User $to, User $agentUser): Conversation
    {
        return $to instanceof Conversation ? $to : $this->findOrCreateDirectConversation->handle($to, $agentUser);
    }

    /**
     * @return Builder<User>
     */
    private function people(User $requester): Builder
    {
        return User::query()->people()->where('stack_id', $requester->stack_id)->knownTo($requester);
    }
}
