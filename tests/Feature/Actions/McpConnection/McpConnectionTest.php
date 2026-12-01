<?php

use App\Actions\McpConnection\GetMcpConnectionSettings;
use App\Actions\McpConnection\RevokeConnectedApp;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Passport\Client;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;

/**
 * An OAuth access token for this person and app, as Passport stores one, with a refresh token.
 */
function connectedAppToken(User $user, Client $client, ?DateTimeInterface $expiresAt = null, bool $refreshable = true): Token
{
    $token = Token::query()->forceCreate([
        'id' => Str::random(80),
        'user_id' => $user->id,
        'client_id' => $client->getKey(),
        'scopes' => ['mcp:use'],
        'revoked' => false,
        'expires_at' => $expiresAt ?? now()->addHour(),
    ]);

    if ($refreshable) {
        RefreshToken::query()->forceCreate([
            'id' => Str::random(80),
            'access_token_id' => $token->id,
            'revoked' => false,
            'expires_at' => now()->addDays(30),
        ]);
    }

    return $token;
}

describe('GetMcpConnectionSettings', function (): void {
    it('lists the apps that can still get tokens as this person', function (): void {
        $person = taskFixture()['user'];
        $claude = Client::factory()->create(['name' => 'Claude']);
        $stale = Client::factory()->create(['name' => 'Old app']);
        connectedAppToken($person, $claude, now()->subHour());
        connectedAppToken($person, $stale, now()->subHour(), refreshable: false);
        connectedAppToken(taskFixture()['user'], Client::factory()->create(['name' => 'Someone else\'s app']));

        $settings = app(GetMcpConnectionSettings::class)->handle($person);

        expect(array_map(fn ($app) => $app->name, $settings->connected_apps))->toBe(['Claude'])
            ->and($settings->server_url)->toBe(url('/mcp'));
    });
});

describe('RevokeConnectedApp', function (): void {
    it('revokes this person\'s tokens for the app, and leaves other people\'s', function (): void {
        $person = taskFixture()['user'];
        $other = taskFixture()['user'];
        $claude = Client::factory()->create(['name' => 'Claude']);
        $mine = connectedAppToken($person, $claude);
        $theirs = connectedAppToken($other, $claude);

        app(RevokeConnectedApp::class)->handle($person, (string) $claude->getKey());

        expect($mine->fresh()->revoked)->toBeTrue()
            ->and($mine->refreshToken()->first()->revoked)->toBeTrue()
            ->and($theirs->fresh()->revoked)->toBeFalse()
            ->and(app(GetMcpConnectionSettings::class)->handle($person)->connected_apps)->toBe([]);
    });
});
