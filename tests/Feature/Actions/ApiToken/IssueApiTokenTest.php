<?php

use App\Actions\ApiToken\Data\CreateApiTokenResultData;
use App\Actions\ApiToken\Data\IssueApiTokenData;
use App\Actions\ApiToken\IssueApiToken;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Sanctum\PersonalAccessToken;

describe('IssueApiToken action', function (): void {
    it('returns a plain-text token and CreateApiTokenResultData, and persists the token row', function (): void {
        $user = User::factory()->create();
        $data = IssueApiTokenData::from([
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'My Device '.uniqid(),
        ]);

        $result = app(IssueApiToken::class)->handle($data);

        expect($result)->toBeInstanceOf(CreateApiTokenResultData::class);
        expect($result->token)->toBeString()->not->toBeEmpty();

        $token = PersonalAccessToken::where('tokenable_id', $user->id)
            ->where('name', $data->device_name)
            ->first();

        expect($token)->not->toBeNull();
    });

    it('throws a ValidationException keyed on email when the password is wrong', function (): void {
        $user = User::factory()->create();
        $data = IssueApiTokenData::from([
            'email' => $user->email,
            'password' => 'wrong-password',
            'device_name' => 'device',
        ]);

        expect(fn () => app(IssueApiToken::class)->handle($data))
            ->toThrow(ValidationException::class);

        try {
            app(IssueApiToken::class)->handle($data);
        } catch (ValidationException $e) {
            expect($e->errors())->toHaveKey('email');
        }
    });

    it('throws a ValidationException keyed on email for an unknown email (no enumeration)', function (): void {
        $data = IssueApiTokenData::from([
            'email' => uniqid().'@nonexistent.example.com',
            'password' => 'password',
            'device_name' => 'device',
        ]);

        expect(fn () => app(IssueApiToken::class)->handle($data))
            ->toThrow(ValidationException::class);

        try {
            app(IssueApiToken::class)->handle($data);
        } catch (ValidationException $e) {
            expect($e->errors())->toHaveKey('email');
        }
    });

    it('refuses an agent or a connected tool with the right password, as for an unknown email', function (string $kind): void {
        $user = User::factory()->{$kind}()->create(['password' => 'password']);

        expectValidationError(fn () => app(IssueApiToken::class)->handle(IssueApiTokenData::from([
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'cli',
        ])), 'email');

        expect($user->tokens()->count())->toBe(0);
    })->with(['agent', 'integration']);

    it('rejects a password alone when the account has two-factor authentication', function (): void {
        $user = User::factory()->withTwoFactor()->create();

        expectValidationError(fn () => app(IssueApiToken::class)->handle(IssueApiTokenData::from([
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'cli',
        ])), 'two_factor_code');

        expect($user->tokens()->count())->toBe(0);
    });

    it('rejects a wrong two-factor code', function (): void {
        $user = User::factory()->withTwoFactor()->create();

        $this->mock(TwoFactorAuthenticationProvider::class)
            ->shouldReceive('verify')->once()->with('secret', '000000')->andReturn(false);

        expectValidationError(fn () => app(IssueApiToken::class)->handle(IssueApiTokenData::from([
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'cli',
            'two_factor_code' => '000000',
        ])), 'two_factor_code');

        expect($user->tokens()->count())->toBe(0);
    });

    it('issues a token with a valid two-factor code', function (): void {
        $user = User::factory()->withTwoFactor()->create();

        $this->mock(TwoFactorAuthenticationProvider::class)
            ->shouldReceive('verify')->once()->with('secret', '123456')->andReturn(true);

        $result = app(IssueApiToken::class)->handle(IssueApiTokenData::from([
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'cli',
            'two_factor_code' => '123456',
        ]));

        expect($result->token)->not->toBeEmpty();
    });
});
