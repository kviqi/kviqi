<?php

namespace App\Actions\Conversation;

use App\Actions\Conversation\Data\AddConversationAgentData;
use App\Actions\Conversation\Helpers\AddParticipants;
use App\Models\AiAgent;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AddConversationAgent
{
    public function __construct(
        private readonly AddParticipants $addParticipants,
    ) {}

    /**
     * Add one of the person's own usable agents to a chat or channel. Adding one already in it
     * changes nothing. It answers only when tagged once more than one person or agent is in it.
     *
     * @throws ValidationException when the conversation is a direct one, or the agent is not one the person can use
     */
    public function handle(User $person, Conversation $conversation, AddConversationAgentData $data): Conversation
    {
        if (! $conversation->isGroup()) {
            throw ValidationException::withMessages([
                'agent_public_id' => ['Agents can only be added to a chat or a channel.'],
            ]);
        }

        $agent = AiAgent::query()
            ->usableBy($person)
            ->where('stack_id', $conversation->stack_id)
            ->where('public_id', $data->agent_public_id)
            ->first();

        if ($agent === null) {
            throw ValidationException::withMessages([
                'agent_public_id' => ['You can only add your own active agents.'],
            ]);
        }

        $this->addParticipants->handle($conversation, [(int) $agent->user_id]);

        return $conversation;
    }
}
