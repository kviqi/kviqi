<?php

use App\Actions\ApiToken\Data\ApiTokenData;
use App\Actions\ApiToken\ListApiTokens;
use App\Models\User;
use Illuminate\Support\Facades\DB;

describe('ListApiTokens action', function (): void {
    it('returns only tokens belonging to the given user', function (): void {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ownerTokenName = 'owner-token-'.uniqid();
        $otherTokenName = 'other-token-'.uniqid();
        $owner->createToken($ownerTokenName);
        $other->createToken($otherTokenName);

        $result = app(ListApiTokens::class)->handle($owner);
        $names = $result->pluck('name')->toArray();

        expect($names)->toContain($ownerTokenName);
        expect($names)->not->toContain($otherTokenName);
    });

    it('returns ApiTokenData instances', function (): void {
        $user = User::factory()->create();
        $user->createToken('api-token-'.uniqid());

        $result = app(ListApiTokens::class)->handle($user);

        expect($result->first())->toBeInstanceOf(ApiTokenData::class);
    });

    it('never includes the token secret value in results', function (): void {
        $user = User::factory()->create();
        $user->createToken('no-secret-'.uniqid());

        $result = app(ListApiTokens::class)->handle($user);

        $first = $result->first();
        expect($first)->toBeInstanceOf(ApiTokenData::class);
        // ApiTokenData only exposes id, name, last_used_at, created_at
        expect($first)->not->toHaveProperty('token');
    });

    it('returns tokens ordered by created_at descending (newer token first)', function (): void {
        $user = User::factory()->create();

        $earlierToken = $user->createToken('token-earlier-'.uniqid());
        $earlierId = $earlierToken->accessToken->id;
        // Force a clearly older created_at using raw DB so SQLite stores it correctly
        DB::table('personal_access_tokens')
            ->where('id', $earlierId)
            ->update(['created_at' => now()->subHour()->format('Y-m-d H:i:s')]);

        $laterToken = $user->createToken('token-later-'.uniqid());
        $laterId = $laterToken->accessToken->id;

        $result = app(ListApiTokens::class)->handle($user);
        $ids = $result->pluck('id')->toArray();

        // Most-recently created token appears first
        expect($ids[0])->toBe($laterId);
        expect($ids[1])->toBe($earlierId);
    });

    it('returns an empty collection when user has no tokens', function (): void {
        $user = User::factory()->create();

        $result = app(ListApiTokens::class)->handle($user);

        expect($result)->toBeEmpty();
    });
});
