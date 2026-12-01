<?php

namespace App\Actions\AgentConnection\Helpers;

use App\Enums\ConnectionAuth;
use App\Models\AiConnection;
use Laravel\Mcp\Client\OAuth\TokenSet;
use Throwable;

/**
 * The token kviqi sends a connection's server: its bearer token, or for an OAuth connection its
 * access token, renewed with the refresh token shortly before it expires. When it can't be
 * renewed, `refresh_error` says so and a stack admin signs in again.
 */
class ConnectionCredentials
{
    /** How long before it expires an access token is renewed. */
    public const int RENEW_BEFORE_SECONDS = 60;

    public function __construct(
        private readonly ConnectionOAuth $oauth,
    ) {}

    public function token(AiConnection $connection): ?string
    {
        if ($connection->auth !== ConnectionAuth::OAuth) {
            return $connection->token;
        }

        $oauth = $connection->oauth;

        if ($oauth === null) {
            return null;
        }

        $expiresAt = $oauth['expires_at'] ?? null;
        $refreshToken = $oauth['refresh_token'] ?? null;

        if ($expiresAt === null || $expiresAt > now()->addSeconds(self::RENEW_BEFORE_SECONDS)->getTimestamp() || $refreshToken === null) {
            return $oauth['access_token'];
        }

        try {
            $renewed = $this->oauth->refresh($connection, $refreshToken);
        } catch (Throwable $exception) {
            $connection->update(['refresh_error' => 'Signing in again is needed: '.ReadConnectionTools::reason($exception)]);

            return $oauth['access_token'];
        }

        $this->store($connection, $renewed, keepRefreshToken: $refreshToken);

        return $renewed->accessToken;
    }

    /**
     * Keep the tokens of a sign-in or a renewal, encrypted on the connection.
     */
    public function store(AiConnection $connection, TokenSet $tokens, ?string $keepRefreshToken = null): void
    {
        $connection->update([
            'oauth' => [
                'access_token' => $tokens->accessToken,
                'refresh_token' => $tokens->refreshToken ?? $keepRefreshToken,
                'expires_at' => $tokens->expiresAt,
                'client_id' => $tokens->clientId ?? $connection->oauth['client_id'] ?? null,
                'client_secret' => $tokens->clientSecret ?? $connection->oauth['client_secret'] ?? null,
            ],
            'refresh_error' => null,
        ]);
    }
}
