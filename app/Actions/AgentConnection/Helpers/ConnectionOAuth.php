<?php

namespace App\Actions\AgentConnection\Helpers;

use App\Models\AiConnection;
use Laravel\Mcp\Client;
use Laravel\Mcp\Client\OAuth\OAuthClient;
use Laravel\Mcp\Client\OAuth\TokenSet;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * OAuth for a connection's MCP server, through laravel/mcp's OAuth client: it finds the server's
 * authorization server, registers kviqi as a client when the server allows it, and uses PKCE.
 * kviqi's callback is `connections.oauth.callback`.
 */
class ConnectionOAuth
{
    public function __construct(
        private readonly EnsureConnectionUrlAllowed $ensureUrlAllowed,
    ) {}

    /**
     * Where to send the admin to sign in. The client and PKCE verifier wait in their session.
     */
    public function redirect(AiConnection $connection): RedirectResponse
    {
        return $this->client($connection)->redirect();
    }

    /**
     * The tokens for the code the authorization server sent back to the callback.
     */
    public function exchange(AiConnection $connection): TokenSet
    {
        return $this->client($connection)->exchangeCallback();
    }

    /**
     * New tokens for a refresh token, as the client kviqi registered as when it signed in.
     */
    public function refresh(AiConnection $connection, #[SensitiveParameter] string $refreshToken): TokenSet
    {
        return $this->client($connection)->refreshCredentials($refreshToken, $connection->oauth['client_id'] ?? null, $connection->oauth['client_secret'] ?? null);
    }

    private function client(AiConnection $connection): OAuthClient
    {
        $this->ensureUrlAllowed->handle($connection->url);

        return Client::web($connection->url)
            ->withOAuth(redirectUri: route('connections.oauth.callback'))
            ->oAuthClient();
    }
}
