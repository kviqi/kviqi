<?php

namespace App\Policies;

use App\Models\AiRoutine;
use App\Models\User;

/**
 * A routine belongs to its owner, who changes, runs and resumes it. Stack admins can also see,
 * pause and delete any routine in their stack. Platform admins pass through `Gate::before`.
 */
class AiRoutinePolicy
{
    /**
     * Guests can't use routines.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasStack() && $user->isPerson() && $user->canUseRoutines();
    }

    public function view(User $user, AiRoutine $routine): bool
    {
        return $this->isOwner($user, $routine) || $this->isStackAdminOf($user, $routine);
    }

    public function create(User $user): bool
    {
        return $user->hasStack() && $user->isPerson() && $user->canUseRoutines();
    }

    public function update(User $user, AiRoutine $routine): bool
    {
        return $this->isOwner($user, $routine);
    }

    public function run(User $user, AiRoutine $routine): bool
    {
        return $this->isOwner($user, $routine);
    }

    public function resume(User $user, AiRoutine $routine): bool
    {
        return $this->isOwner($user, $routine);
    }

    public function pause(User $user, AiRoutine $routine): bool
    {
        return $this->isOwner($user, $routine) || $this->isStackAdminOf($user, $routine);
    }

    public function delete(User $user, AiRoutine $routine): bool
    {
        return $this->isOwner($user, $routine) || $this->isStackAdminOf($user, $routine);
    }

    private function isOwner(User $user, AiRoutine $routine): bool
    {
        return $user->canUseRoutines() && (int) $routine->owner_user_id === (int) $user->id && (int) $routine->stack_id === (int) $user->stack_id;
    }

    private function isStackAdminOf(User $user, AiRoutine $routine): bool
    {
        return $user->isStackAdmin() && (int) $routine->stack_id === (int) $user->stack_id;
    }
}
