<?php

namespace App\Actions\Stack;

use App\Models\StackInvite;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CancelStackInvite
{
    /**
     * @throws ValidationException
     */
    public function handle(User $admin, StackInvite $invite): void
    {
        if (! $admin->hasStack() || ! $admin->isStackAdmin()) {
            throw ValidationException::withMessages([
                'invite' => ['Only stack administrators can cancel invitations.'],
            ]);
        }

        if ($invite->stack_id !== $admin->stack_id) {
            throw ValidationException::withMessages([
                'invite' => ['This invitation does not belong to your workspace.'],
            ]);
        }

        if ($invite->accepted_at !== null) {
            throw ValidationException::withMessages([
                'invite' => ['Accepted invitations cannot be cancelled.'],
            ]);
        }

        $invite->delete();
    }
}
