<?php

namespace App\Policies;

use App\Models\GitHubCiTrigger;
use App\Models\User;

/**
 * GitHub CI failure triggers are managed by stack admins. Platform admins bypass via Gate::before.
 */
class GitHubCiTriggerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStackAdmin();
    }

    public function view(User $user, GitHubCiTrigger $trigger): bool
    {
        return $user->isStackAdmin() && (int) $trigger->stack_id === (int) $user->stack_id;
    }

    public function create(User $user): bool
    {
        return $user->isStackAdmin();
    }

    public function update(User $user, GitHubCiTrigger $trigger): bool
    {
        return $this->view($user, $trigger);
    }

    public function delete(User $user, GitHubCiTrigger $trigger): bool
    {
        return $this->view($user, $trigger);
    }
}
