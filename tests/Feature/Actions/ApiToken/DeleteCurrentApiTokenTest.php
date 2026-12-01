<?php

use App\Actions\ApiToken\DeleteCurrentApiToken;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;

describe('DeleteCurrentApiToken action', function (): void {
    it('deletes only the token the request was made with', function (): void {
        $user = User::factory()->create();
        /** @var PersonalAccessToken $currentToken */
        $currentToken = $user->createToken('desktop')->accessToken;
        /** @var PersonalAccessToken $otherToken */
        $otherToken = $user->createToken('cli')->accessToken;

        app(DeleteCurrentApiToken::class)->handle($currentToken);

        expect(PersonalAccessToken::find($currentToken->id))->toBeNull();
        expect(PersonalAccessToken::find($otherToken->id))->not->toBeNull();
    });

    it('does not delete any token for a session request', function (): void {
        $user = User::factory()->create();
        /** @var PersonalAccessToken $token */
        $token = $user->createToken('desktop')->accessToken;

        app(DeleteCurrentApiToken::class)->handle(new TransientToken);
        app(DeleteCurrentApiToken::class)->handle(null);

        expect(PersonalAccessToken::find($token->id))->not->toBeNull();
    });
});
