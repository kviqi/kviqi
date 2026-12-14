<?php

namespace App\Policies;

use App\Models\AiApproval;
use App\Models\User;

class AiApprovalPolicy
{
    /**
     * Only the person who started the run decides its approvals. Route binding already
     * hides an approval from everyone else, platform admins included. Someone who may no longer
     * start agents, such as a member made a guest, can't decide the ones left from before.
     */
    public function decide(User $user, AiApproval $approval): bool
    {
        return $user->isPerson()
            && $user->canStartSharedAgents()
            && (int) $approval->requested_by === (int) $user->id;
    }

    /**
     * Only its requester reads the whole text of a file it proposes to save, as only they see the
     * file on its card.
     */
    public function viewProposedFile(User $user, AiApproval $approval): bool
    {
        return $this->decide($user, $approval);
    }
}
