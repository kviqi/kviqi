<?php

namespace App\Policies;

use App\Models\AiRuntime;
use App\Models\User;

class AiRuntimePolicy
{
    /**
     * A runtime can be revoked by an admin of its stack, and a personal one also by its owner.
     * A shared machine runs everyone's shared agents, so whoever paired it can't revoke it
     * once they are no longer an admin.
     */
    public function delete(User $user, AiRuntime $runtime): bool
    {
        return ($user->isStackAdmin() && (int) $runtime->stack_id === (int) $user->stack_id)
            || (! $runtime->is_shared && (int) $runtime->owner_user_id === (int) $user->id);
    }

    /**
     * Renaming follows the same rule as revoking (`delete()`).
     */
    public function update(User $user, AiRuntime $runtime): bool
    {
        return $this->delete($user, $runtime);
    }
}
