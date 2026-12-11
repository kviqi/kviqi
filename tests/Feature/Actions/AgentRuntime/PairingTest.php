<?php

use App\Actions\AgentRuntime\ApprovePairing;
use App\Actions\AgentRuntime\Data\ApprovePairingData;
use App\Actions\AgentRuntime\Data\PollPairingData;
use App\Actions\AgentRuntime\Data\StartPairingData;
use App\Actions\AgentRuntime\PollPairing;
use App\Actions\AgentRuntime\StartPairing;
use App\Models\AiRuntime;
use App\Models\AiRuntimePairing;
use App\Models\Stack;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

describe('runtime pairing', function (): void {
    it('stores only a hash of the device code', function (): void {
        $started = app(StartPairing::class)->handle(StartPairingData::from(['name' => 'Laptop']));

        $pairing = AiRuntimePairing::where('user_code', $started->user_code)->firstOrFail();

        expect($pairing->device_code_hash)->toBe(hash('sha256', $started->device_code));
        expect($pairing->device_code_hash)->not->toBe($started->device_code);
    });

    it('stays pending until a person approves it', function (): void {
        $started = app(StartPairing::class)->handle(StartPairingData::from(['name' => 'Laptop']));

        $status = app(PollPairing::class)->handle(PollPairingData::from(['device_code' => $started->device_code]));

        expect($status->approved)->toBeFalse();
        expect($status->runtime_token)->toBeNull();
    });

    it('creates a runtime owned by the approver and returns its token once', function (): void {
        $stack = Stack::factory()->create();
        $user = User::factory()->create(['stack_id' => $stack->id]);
        $started = app(StartPairing::class)->handle(StartPairingData::from(['name' => 'Laptop']));

        app(ApprovePairing::class)->handle($user, ApprovePairingData::from(['user_code' => strtolower($started->user_code)]));
        $status = app(PollPairing::class)->handle(PollPairingData::from(['device_code' => $started->device_code]));

        $runtime = AiRuntime::where('public_id', $status->runtime_public_id)->firstOrFail();

        expect($status->approved)->toBeTrue();
        expect($runtime->stack_id)->toBe($stack->id);
        expect($runtime->owner_user_id)->toBe($user->id);
        expect($runtime->name)->toBe('Laptop');
        expect($runtime->token_hash)->toBe(hash('sha256', $status->runtime_token));

        expectValidationError(
            fn () => app(PollPairing::class)->handle(PollPairingData::from(['device_code' => $started->device_code])),
            'device_code',
        );
    });

    it('names the runtime what the approver typed, or keeps the machine\'s own name', function (?string $typed, string $expected): void {
        $user = User::factory()->create();
        $started = app(StartPairing::class)->handle(StartPairingData::from(['name' => 'kofoed-laptop (desktop app)']));

        app(ApprovePairing::class)->handle($user, ApprovePairingData::from(['user_code' => $started->user_code, 'name' => $typed]));
        $status = app(PollPairing::class)->handle(PollPairingData::from(['device_code' => $started->device_code]));

        expect(AiRuntime::where('public_id', $status->runtime_public_id)->value('name'))->toBe($expected);
    })->with([
        'a typed name' => ['  Work laptop ', 'Work laptop'],
        'no name' => [null, 'kofoed-laptop (desktop app)'],
        'only spaces' => ['   ', 'kofoed-laptop (desktop app)'],
    ]);

    it('rejects an unknown or expired code', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-01 12:00:00'));
        $user = User::factory()->create();
        $started = app(StartPairing::class)->handle(StartPairingData::from(['name' => 'Laptop']));

        expectValidationError(
            fn () => app(ApprovePairing::class)->handle($user, ApprovePairingData::from(['user_code' => 'NOTACODE'])),
            'user_code',
        );

        Date::setTestNow(CarbonImmutable::parse('2026-07-01 12:11:00'));

        expectValidationError(
            fn () => app(ApprovePairing::class)->handle($user, ApprovePairingData::from(['user_code' => $started->user_code])),
            'user_code',
        );

        Date::setTestNow();
    });

    it('does not let a code be approved twice', function (): void {
        $started = app(StartPairing::class)->handle(StartPairingData::from(['name' => 'Laptop']));
        $data = ApprovePairingData::from(['user_code' => $started->user_code]);

        app(ApprovePairing::class)->handle(User::factory()->create(), $data);

        expectValidationError(fn () => app(ApprovePairing::class)->handle(User::factory()->create(), $data), 'user_code');
    });
});
