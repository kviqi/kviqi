<?php

namespace App\Actions\AgentApproval\Helpers;

use App\Actions\Conversation\Helpers\FindOrCreateDirectConversation;
use App\Models\Conversation;
use App\Models\User;

/**
 * Where an approval and its outcome are posted: the conversation the run answers in, such as a
 * chat, while the requester is still in it, and otherwise the requester's direct conversation
 * with the agent.
 */
class ResolveApprovalConversation
{
    public function __construct(
        private readonly FindOrCreateDirectConversation $findOrCreateDirectConversation,
    ) {}

    /**
     * @param  Conversation|int|null  $runConversation  the conversation of the run that proposed it, or its id
     */
    public function handle(Conversation|int|null $runConversation, User $requester, User $agentUser): Conversation
    {
        if ($runConversation instanceof Conversation) {
            if ($runConversation->hasParticipant($requester)) {
                return $runConversation;
            }
        } elseif ($runConversation !== null) {
            $conversation = Conversation::query()
                ->withoutGlobalScope('stack')
                ->whereKey($runConversation)
                ->withParticipant($requester)
                ->first();

            if ($conversation !== null) {
                return $conversation;
            }
        }

        return $this->findOrCreateDirectConversation->handle($requester, $agentUser);
    }
}
