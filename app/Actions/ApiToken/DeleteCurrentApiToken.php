<?php

namespace App\Actions\ApiToken;

use Laravel\Passport\AccessToken;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;

class DeleteCurrentApiToken
{
    /**
     * Delete the personal token a request was made with, so a client can sign itself out.
     *
     * A request made with the web session carries a transient token, or none, and an OAuth
     * token is signed out from Connect your AI, so nothing is deleted for those.
     *
     * @param  AccessToken<mixed>|PersonalAccessToken|TransientToken|null  $currentToken
     */
    public function handle(AccessToken|PersonalAccessToken|TransientToken|null $currentToken): void
    {
        if ($currentToken instanceof PersonalAccessToken) {
            $currentToken->delete();
        }
    }
}
