<?php

namespace App\Actions\Routine\Helpers;

use App\Actions\Conversation\Helpers\FindOrCreateDirectConversation;
use App\Actions\Conversation\Helpers\PostConversationMessage;
use App\Models\AiAgent;
use App\Models\AiRoutine;

class NotifyRoutineOwner
{
    public function __construct(
        private readonly FindOrCreateDirectConversation $findOrCreateDirectConversation,
        private readonly PostConversationMessage $postConversationMessage,
    ) {}

    /**
     * Tell the owner something about their routine, from its agent, in their conversation with
     * it: their inbox, where its runs answer by default. Nobody is told when the agent is gone,
     * or the owner has left the routine's stack.
     */
    public function handle(AiRoutine $routine, string $body): void
    {
        $owner = $routine->owner;
        $agentUser = AiAgent::query()->withoutGlobalScope('stack')->withTrashed()->with('user')->find($routine->agent_id)?->user;

        if ($owner === null || ! $owner->isPerson() || (int) $owner->stack_id !== (int) $routine->stack_id || $agentUser === null) {
            return;
        }

        $this->postConversationMessage->handle(
            $this->findOrCreateDirectConversation->handle($owner, $agentUser),
            $agentUser,
            $body,
        );
    }
}
