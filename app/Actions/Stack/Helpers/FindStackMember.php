<?php

namespace App\Actions\Stack\Helpers;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class FindStackMember
{
    /**
     * The person in the admin's stack with this email, locked for the rest of the transaction.
     * Agents and connected tools are not members, so they are not found.
     *
     * @throws ValidationException
     */
    public function handle(User $admin, string $email): User
    {
        if (! $admin->isStackAdmin()) {
            throw ValidationException::withMessages([
                'email' => ['Only stack administrators can manage members.'],
            ]);
        }

        $member = User::query()
            ->where('stack_id', $admin->stack_id)
            ->people()
            ->whereRaw('LOWER(email) = ?', [strtolower($email)])
            ->lockForUpdate()
            ->first();

        if ($member === null) {
            throw ValidationException::withMessages([
                'email' => ['This person is not a member of your workspace.'],
            ]);
        }

        return $member;
    }
}
