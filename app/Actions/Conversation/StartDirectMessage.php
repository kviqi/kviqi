<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\ConversationPersonData;
use App\Actions\Conversation\Data\DirectMessageData;
use App\Actions\Conversation\Helpers\FindOrCreateDirectConversation;
use App\Models\AiAgent;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class StartDirectMessage
{
    public function __construct(
        private readonly FindOrCreateDirectConversation $findOrCreateDirectConversation,
    ) {}

    /**
     * The person's direct conversation with another person in their stack, created when it does
     * not exist yet. It shows in the inbox once it has a message, so nobody is told yet.
     *
     * @throws ValidationException when the email is not another person in the stack
     */
    public function handle(User $person, ConversationPersonData $data): Conversation
    {
        $other = User::query()
            ->where('stack_id', $person->stack_id)
            ->people()
            ->knownTo($person)
            ->whereKeyNot($person->id)
            ->whereEmailIn([$data->email])
            ->first();

        if ($other === null) {
            throw ValidationException::withMessages([
                'email' => ['You can message only other people in this workspace.'],
            ]);
        }

        return $this->findOrCreateDirectConversation->handle($person, $other);
    }

    /**
     * The person's direct conversation with an agent they can use, their own or a shared one: the same one the
     * agent reaches them in. Each reply there starts a run of the agent, as in a chat, but there
     * is no title and no second conversation with the same agent.
     *
     * @throws ValidationException when the agent is not one this person can use
     */
    public function withAgent(User $person, string $agentPublicId): Conversation
    {
        $agent = AiAgent::query()
            ->usableBy($person)
            ->where('public_id', $agentPublicId)
            ->with('user')
            ->first();

        if ($agent === null || $agent->user === null) {
            throw ValidationException::withMessages([
                'agent_public_id' => ['You can message only your own agents and shared agents.'],
            ]);
        }

        return $this->findOrCreateDirectConversation->handle($person, $agent->user);
    }

    /**
     * Whoever the data names: an agent when it gives one, else a person.
     *
     * @throws ValidationException when that is not someone this person can message
     */
    public function handleData(User $person, DirectMessageData $data): Conversation
    {
        if ($data->agent_public_id !== null) {
            return $this->withAgent($person, $data->agent_public_id);
        }

        return $this->handle($person, new ConversationPersonData((string) $data->email));
    }
}
