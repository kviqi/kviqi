<?php

namespace App\Policies;

use App\Models\AiRepository;
use App\Models\User;

/**
 * Repositories are managed by stack admins. Platform admins bypass via Gate::before.
 */
class AiRepositoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStackAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isStackAdmin();
    }

    public function update(User $user, AiRepository $repository): bool
    {
        return $user->isStackAdmin() && (int) $repository->stack_id === (int) $user->stack_id;
    }

    public function delete(User $user, AiRepository $repository): bool
    {
        return $this->update($user, $repository);
    }
}
