<?php

namespace App\Actions\Stack\Helpers;

use App\Enums\StackRole;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class EnsureAnotherStackAdmin
{
    /**
     * Stop the stack's only admin from losing the role, so someone can always manage it.
     * The other admins are locked, so two admins can't demote each other at once.
     *
     * @throws ValidationException
     */
    public function handle(User $member): void
    {
        if ($member->stack_role !== StackRole::Admin) {
            return;
        }

        $hasAnotherAdmin = User::query()
            ->where('stack_id', $member->stack_id)
            ->people()
            ->where('stack_role', StackRole::Admin)
            ->whereKeyNot($member->id)
            ->lockForUpdate()
            ->exists();

        if (! $hasAnotherAdmin) {
            throw ValidationException::withMessages([
                'email' => ['Make someone else an admin first. A workspace needs at least one.'],
            ]);
        }
    }
}
