<?php

use App\Actions\DeviceSignIn\ApproveDeviceSignIn;
use App\Actions\DeviceSignIn\Data\ApproveDeviceSignInData;
use App\Actions\DeviceSignIn\Data\DeviceSignInStartedData;
use App\Actions\DeviceSignIn\Data\DeviceSignInStatusData;
use App\Actions\DeviceSignIn\Data\PollDeviceSignInData;
use App\Actions\DeviceSignIn\Data\StartDeviceSignInData;
use App\Actions\DeviceSignIn\PollDeviceSignIn;
use App\Actions\DeviceSignIn\ShowDeviceSignIn;
use App\Actions\DeviceSignIn\StartDeviceSignIn;
use App\Actions\Shared\Helpers\DeviceCodes;
use App\Models\DeviceSignIn;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

function startSignIn(): DeviceSignInStartedData
{
    return app(StartDeviceSignIn::class)->handle(StartDeviceSignInData::from(['device_name' => 'Studio Mac']));
}

function pollSignIn(string $deviceCode): DeviceSignInStatusData
{
    return app(PollDeviceSignIn::class)->handle(PollDeviceSignInData::from(['device_code' => $deviceCode]));
}

function approveSignIn(string $userCode, ?User $approver = null): void
{
    app(ApproveDeviceSignIn::class)->handle($approver ?? User::factory()->create(), ApproveDeviceSignInData::from(['user_code' => $userCode]));
}

describe('starting a sign-in', function (): void {
    it('returns a device code, an upper-case user code and a verification URL with the code', function (): void {
        $started = startSignIn();

        expect($started->device_code)->not->toBeEmpty();
        expect($started->user_code)->toMatch('/^[A-Z0-9]{8}$/');
        expect($started->verification_url)->toBe(route('device.show', ['code' => $started->user_code]));
        expect($started->poll_after_seconds)->toBeGreaterThan(0);
    });

    it('stores only a hash of the device code', function (): void {
        $started = startSignIn();

        $signIn = DeviceSignIn::where('user_code', $started->user_code)->firstOrFail();

        expect($signIn->device_code_hash)->toBe(DeviceCodes::hash($started->device_code));
        expect($signIn->device_name)->toBe('Studio Mac');
        expect($signIn->approved_by)->toBeNull();
    });

    it('rejects a device name with control or direction characters', function (string $deviceName): void {
        expectValidationError(
            fn () => StartDeviceSignInData::validateAndCreate(['device_name' => $deviceName]),
            'device_name',
        );
    })->with([
        'newline' => "Studio Mac\nkviqi security check",
        'right-to-left override' => "Studio \u{202E}caM",
    ]);

    it('deletes sign-ins that have expired', function (): void {
        $expired = DeviceSignIn::factory()->expired()->create();

        startSignIn();

        expect(DeviceSignIn::find($expired->id))->toBeNull();
    });
});

describe('polling a sign-in', function (): void {
    it('returns no token before a person approves it', function (): void {
        $status = pollSignIn(startSignIn()->device_code);

        expect($status->approved)->toBeFalse();
        expect($status->token)->toBeNull();
    });

    it('rejects an unknown or expired device code', function (string $deviceCode): void {
        expectValidationError(fn () => pollSignIn($deviceCode), 'device_code');
    })->with([
        'unknown' => fn () => 'not-a-device-code',
        'expired' => function (): string {
            $deviceCode = 'expired-'.uniqid();
            DeviceSignIn::factory()->withDeviceCode($deviceCode)->expired()->create();

            return $deviceCode;
        },
    ]);
});

describe('approving a sign-in', function (): void {
    it('gives the device a token for the approver once', function (): void {
        $user = User::factory()->create();
        $started = startSignIn();

        approveSignIn('  '.strtolower($started->user_code).' ', $user);
        $status = pollSignIn($started->device_code);

        $token = PersonalAccessToken::findToken($status->token);

        expect($status->approved)->toBeTrue();
        expect($token->tokenable->is($user))->toBeTrue();
        expect($token->name)->toBe('kviqi desktop on Studio Mac');
        expect($token->expires_at)->not->toBeNull();
        expect(DeviceSignIn::where('user_code', $started->user_code)->exists())->toBeFalse();

        expectValidationError(fn () => pollSignIn($started->device_code), 'device_code');
    });

    it('rejects an unknown or expired code', function (string $userCode): void {
        expectValidationError(fn () => approveSignIn($userCode), 'user_code');
    })->with([
        'unknown' => fn () => 'NOTACODE',
        'expired' => fn () => DeviceSignIn::factory()->expired()->create()->user_code,
    ]);

    it('rejects a code that was already approved and keeps the first approver', function (): void {
        $firstApprover = User::factory()->create();
        $signIn = DeviceSignIn::factory()->approvedBy($firstApprover)->create();

        expectValidationError(fn () => approveSignIn($signIn->user_code), 'user_code');

        expect($signIn->fresh()->approved_by)->toBe($firstApprover->id);
    });

    it('rejects a connected tool and leaves the sign-in pending', function (): void {
        $signIn = DeviceSignIn::factory()->create();

        expectValidationError(fn () => approveSignIn($signIn->user_code, User::factory()->integration()->create()), 'user_code');

        expect($signIn->fresh()->approved_by)->toBeNull();
    });

    it('rejects an agent and leaves the sign-in pending', function (): void {
        $signIn = DeviceSignIn::factory()->create();

        expectValidationError(fn () => approveSignIn($signIn->user_code, User::factory()->agent()->create()), 'user_code');

        expect($signIn->fresh()->approved_by)->toBeNull();
    });
});

describe('showing a sign-in', function (): void {
    it('returns the device name for a code typed with a space and a dash', function (): void {
        $signIn = DeviceSignIn::factory()->create(['device_name' => 'Studio Mac']);
        $typed = strtolower(substr($signIn->user_code, 0, 4).' - '.substr($signIn->user_code, 4));

        $shown = app(ShowDeviceSignIn::class)->handle($typed);

        expect($shown->device_name)->toBe('Studio Mac');
        expect($shown->user_code)->toBe($signIn->user_code);
    });

    it('returns nothing for a code that cannot be approved', function (string $userCode): void {
        expect(app(ShowDeviceSignIn::class)->handle($userCode))->toBeNull();
    })->with([
        'unknown' => fn () => 'NOTACODE',
        'expired' => fn () => DeviceSignIn::factory()->expired()->create()->user_code,
        'approved' => fn () => DeviceSignIn::factory()->approvedBy(User::factory()->create())->create()->user_code,
        'blank' => fn () => '   ',
    ]);
});
