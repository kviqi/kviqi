<?php

namespace App\Actions\Conversation;

use App\Actions\AgentRun\CancelAgentRun;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RemoveConversationAgent
{
    public function __construct(
        private readonly CancelAgentRun $cancelAgentRun,
        private readonly BroadcastConversationChange $broadcastConversationChange,
    ) {}

    /**
     * The agent with this public id among a chat's or channel's participants, for the controller
     * to authorize removing it with the `removeAgent` policy.
     *
     * @throws ValidationException when the conversation is a direct one, or no such agent is in it
     */
    public function findAgent(Conversation $conversation, string $agentPublicId): AiAgent
    {
        if (! $conversation->isGroup()) {
            throw ValidationException::withMessages([
                'agent_public_id' => ['Agents can only be removed from a chat or a channel.'],
            ]);
        }

        $agent = AiAgent::query()
            ->withoutGlobalScope('stack')
            ->withTrashed()
            ->where('stack_id', $conversation->stack_id)
            ->where('public_id', $agentPublicId)
            ->whereIn('user_id', $conversation->participants()->select('user_id'))
            ->first();

        if ($agent === null) {
            throw ValidationException::withMessages([
                'agent_public_id' => ['That agent is not in this conversation.'],
            ]);
        }

        return $agent;
    }

    /**
     * Take an agent out of a chat or channel, and stop its runs still answering in it. Its owner,
     * the creator and stack admins may.
     *
     * @param  AiAgent  $agent  from `findAgent()`
     *
     * @throws AuthorizationException when the person is not the agent's owner, the creator or a stack admin
     */
    public function handle(User $person, Conversation $conversation, AiAgent $agent): void
    {
        if ((int) $agent->owner_user_id !== (int) $person->id && ! $conversation->isManageableBy($person)) {
            throw new AuthorizationException('Only the agent\'s owner, the creator and stack admins can remove it.');
        }

        DB::transaction(function () use ($conversation, $agent): void {
            ConversationParticipant::query()
                ->where('conversation_id', $conversation->id)
                ->where('user_id', $agent->user_id)
                ->delete();

            $conversation->runs()
                ->withoutGlobalScope('stack')
                ->where('agent_id', $agent->id)
                ->active()
                ->get()
                ->each(fn (AiRun $run) => $this->cancelAgentRun->handle($run));
        });

        $this->broadcastConversationChange->handle($conversation);
    }
}
