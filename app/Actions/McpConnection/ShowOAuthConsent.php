<?php

namespace App\Actions\McpConnection;

use App\Actions\McpConnection\Data\OAuthConsentData;
use Illuminate\Http\Request;
use Laravel\Passport\Client;

class ShowOAuthConsent
{
    /**
     * What the consent page shows when an AI app asks to act as the signed-in person.
     * Passport has already checked the request, its client and redirect address, and keeps
     * it in the session under `auth_token`.
     *
     * The page always names where the code goes. A request may leave `redirect_uri` out when
     * the app registered only one, and the code then goes to that one.
     */
    public function handle(Client $client, Request $request, string $authToken): OAuthConsentData
    {
        $redirectUri = $request->string('redirect_uri')->toString() ?: (string) ($client->redirect_uris[0] ?? '');

        return new OAuthConsentData(
            client_name: $client->name,
            redirect_host: $redirectUri !== '' ? parse_url($redirectUri, PHP_URL_HOST) ?: $redirectUri : null,
            client_id: (string) $client->getKey(),
            auth_token: $authToken,
            state: $request->string('state')->toString() ?: null,
            csrf_token: csrf_token(),
        );
    }
}
