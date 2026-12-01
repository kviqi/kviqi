<?php

use App\Actions\ApiToken\DeleteApiToken;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Sanctum\PersonalAccessToken;

describe('DeleteApiToken action', function (): void {
    it('deletes a token that belongs to the given user', function (): void {
        $user = User::factory()->create();
        $newToken = $user->createToken('to-delete-'.uniqid());
        /** @var PersonalAccessToken $token */
        $token = $newToken->accessToken;
        $tokenId = $token->id;

        app(DeleteApiToken::class)->handle($user, $token);

        expect(PersonalAccessToken::find($tokenId))->toBeNull();
    });

    it('throws AuthorizationException when the token belongs to another user', function (): void {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $newToken = $owner->createToken('owners-token-'.uniqid());
        /** @var PersonalAccessToken $token */
        $token = $newToken->accessToken;

        expect(fn () => app(DeleteApiToken::class)->handle($attacker, $token))
            ->toThrow(AuthorizationException::class);
    });

    it('does not delete the token when ownership check fails', function (): void {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $newToken = $owner->createToken('stays-alive-'.uniqid());
        /** @var PersonalAccessToken $token */
        $token = $newToken->accessToken;
        $tokenId = $token->id;

        try {
            app(DeleteApiToken::class)->handle($attacker, $token);
        } catch (AuthorizationException) {
            // expected — the token must still exist
        }

        expect(PersonalAccessToken::find($tokenId))->not->toBeNull();
    });
});
