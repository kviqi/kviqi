<?php

namespace App\Actions\ApiToken;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Sanctum\PersonalAccessToken;

class DeleteApiToken
{
    /**
     * Delete a personal API token, ensuring it belongs to the given user.
     *
     * @throws AuthorizationException when the token does not belong to the user.
     */
    public function handle(User $user, PersonalAccessToken $token): void
    {
        if ((int) $token->tokenable_id !== $user->id || $token->tokenable_type !== $user->getMorphClass()) {
            throw new AuthorizationException('This token does not belong to you.');
        }

        $token->delete();
    }
}
