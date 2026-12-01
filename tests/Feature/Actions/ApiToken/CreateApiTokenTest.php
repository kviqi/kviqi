<?php

use App\Actions\ApiToken\CreateApiToken;
use App\Actions\ApiToken\Data\ApiTokenData;
use App\Actions\ApiToken\Data\CreateApiTokenData;
use App\Actions\ApiToken\Data\CreateApiTokenResultData;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

describe('CreateApiToken action', function (): void {
    it('returns a CreateApiTokenResultData with the plain-text token and ApiTokenData', function (): void {
        $user = User::factory()->create();
        $data = CreateApiTokenData::from(['name' => 'my-token-'.uniqid()]);

        $result = app(CreateApiToken::class)->handle($user, $data);

        expect($result)->toBeInstanceOf(CreateApiTokenResultData::class);
        expect($result->token)->toBeString()->not->toBeEmpty();
        expect($result->api_token)->toBeInstanceOf(ApiTokenData::class);
        expect($result->api_token->name)->toBe($data->name);
    });

    it('persists the token in personal_access_tokens for the user', function (): void {
        $user = User::factory()->create();
        $data = CreateApiTokenData::from(['name' => 'persisted-token-'.uniqid()]);

        $result = app(CreateApiToken::class)->handle($user, $data);

        $token = PersonalAccessToken::find($result->api_token->id);

        expect($token)->not->toBeNull();
        expect((int) $token->tokenable_id)->toBe($user->id);
        expect($token->name)->toBe($data->name);
    });

    it('the plain-text token is only available in the result object (not stored)', function (): void {
        $user = User::factory()->create();
        $data = CreateApiTokenData::from(['name' => 'secret-token-'.uniqid()]);

        $result = app(CreateApiToken::class)->handle($user, $data);

        $stored = PersonalAccessToken::find($result->api_token->id);

        // The plain-text token should NOT equal the stored hashed token value
        expect($result->token)->not->toBe($stored->token);
    });

    it('ApiTokenData does not include the token secret value', function (): void {
        $user = User::factory()->create();
        $data = CreateApiTokenData::from(['name' => 'no-secret-'.uniqid()]);

        $result = app(CreateApiToken::class)->handle($user, $data);
        $tokenData = $result->api_token;

        // ApiTokenData only has: id, name, last_used_at, created_at
        expect($tokenData)->not->toHaveProperty('token');
    });

    it('sets the token to expire after the configured lifetime', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-01 12:00:00'));
        config(['sanctum.token_lifetime_days' => 30]);
        $user = User::factory()->create();

        $result = app(CreateApiToken::class)->handle($user, CreateApiTokenData::from(['name' => 'expiring']));

        expect($result->api_token->expires_at)->toBe(CarbonImmutable::parse('2026-07-31 12:00:00')->toIso8601String());

        Date::setTestNow();
    });

    it('refuses to create a token for a connected tool', function (): void {
        $tool = User::factory()->integration()->create();

        expectValidationError(fn () => app(CreateApiToken::class)->handle($tool, CreateApiTokenData::from(['name' => 'Tool token'])), 'name');

        expect($tool->tokens()->count())->toBe(0);
    });

    it('refuses to create a token for an agent', function (): void {
        $agent = User::factory()->agent()->create();

        expect(fn () => app(CreateApiToken::class)->handle($agent, CreateApiTokenData::from(['name' => 'Agent token'])))
            ->toThrow(ValidationException::class);

        expect($agent->tokens()->count())->toBe(0);
    });
});
