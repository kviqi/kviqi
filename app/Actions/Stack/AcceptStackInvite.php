<?php

namespace App\Actions\Stack;

use App\Actions\Stack\Data\StackInviteData;
use App\Models\StackInvite;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcceptStackInvite
{
    /**
     * @throws ValidationException
     */
    public function handle(User $user, StackInvite $invite): StackInviteData
    {
        if ($user->hasStack()) {
            throw ValidationException::withMessages([
                'invite' => ['You already belong to a workspace.'],
            ]);
        }

        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages([
                'invite' => ['Verify your email address before joining a workspace.'],
            ]);
        }

        if (! $invite->isPending()) {
            throw ValidationException::withMessages([
                'invite' => ['This invitation is no longer valid.'],
            ]);
        }

        if (strtolower($user->email) !== strtolower($invite->email)) {
            throw ValidationException::withMessages([
                'invite' => ['This invitation was sent to a different email address.'],
            ]);
        }

        DB::transaction(function () use ($user, $invite): void {
            $user->update([
                'stack_id' => $invite->stack_id,
                'stack_role' => $invite->stack_role,
            ]);

            $invite->update(['accepted_at' => now()]);
        });

        $invite->refresh();

        return StackInviteData::fromModel($invite);
    }
}
