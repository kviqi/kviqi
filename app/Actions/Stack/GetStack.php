<?php

namespace App\Actions\Stack;

use App\Actions\Stack\Data\StackData;
use App\Models\User;

class GetStack
{
    /**
     * Return the authenticated user's stack metadata.
     */
    public function handle(User $user): StackData
    {
        if (! $user->hasStack()) {
            abort(403, 'Complete workspace onboarding first.');
        }

        $user->loadMissing('stack');

        return StackData::fromModel($user->stack);
    }
}
