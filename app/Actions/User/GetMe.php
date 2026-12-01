<?php

namespace App\Actions\User;

use App\Actions\User\Data\MeData;
use App\Actions\User\Data\MeStackData;
use App\Models\User;

class GetMe
{
    /**
     * Return the authenticated user's bootstrap profile for headless clients.
     */
    public function handle(User $user): MeData
    {
        $hasStack = $user->hasStack();

        if ($hasStack) {
            $user->loadMissing('stack');
        }

        return new MeData(
            name: $user->name,
            email: $user->email,
            stack_role: $hasStack ? $user->stack_role : null,
            is_admin: $user->is_admin,
            email_verified_at: $user->email_verified_at?->toIso8601String(),
            has_stack: $hasStack,
            stack: $hasStack && $user->stack !== null
                ? MeStackData::fromModel($user->stack)
                : null,
            two_factor_enabled: $user->hasEnabledTwoFactorAuthentication(),
        );
    }
}
