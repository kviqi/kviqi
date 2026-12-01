<?php

namespace App\Policies;

use App\Models\AiAgent;
use App\Models\User;

class AiAgentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasStack();
    }

    /**
     * The agents page lists a member's own agents, the stack's shared agents and, for a
     * stack admin, every agent in the stack, so those are the agents they can open.
     */
    public function view(User $user, AiAgent $agent): bool
    {
        return $agent->isViewableBy($user);
    }

    public function create(User $user): bool
    {
        return $user->hasStack();
    }

    /**
     * A personal agent runs on its owner's machine, so only they can change it. A shared
     * agent is changed by the stack's admins.
     */
    public function update(User $user, AiAgent $agent): bool
    {
        if ($agent->isShared()) {
            return $user->isStackAdmin() && (int) $agent->stack_id === (int) $user->stack_id;
        }

        return (int) $agent->owner_user_id === (int) $user->id;
    }

    /**
     * Stack admins can also remove an agent, for example when someone has left.
     */
    public function delete(User $user, AiAgent $agent): bool
    {
        return $this->update($user, $agent)
            || ($user->isStackAdmin() && (int) $agent->stack_id === (int) $user->stack_id);
    }
}
