<?php

namespace App\Policies;

use App\Models\GitHubIssueTrigger;
use App\Models\User;

/**
 * GitHub issue triggers are managed by stack admins. Platform admins bypass via Gate::before.
 */
class GitHubIssueTriggerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStackAdmin();
    }

    public function view(User $user, GitHubIssueTrigger $trigger): bool
    {
        return $user->isStackAdmin() && (int) $trigger->stack_id === (int) $user->stack_id;
    }

    public function create(User $user): bool
    {
        return $user->isStackAdmin();
    }

    public function update(User $user, GitHubIssueTrigger $trigger): bool
    {
        return $this->view($user, $trigger);
    }

    public function delete(User $user, GitHubIssueTrigger $trigger): bool
    {
        return $this->view($user, $trigger);
    }
}
