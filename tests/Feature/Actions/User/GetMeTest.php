<?php

use App\Actions\User\Data\MeData;
use App\Actions\User\Data\MeStackData;
use App\Actions\User\GetMe;
use App\Enums\StackRole;
use App\Models\Stack;
use App\Models\User;

describe('GetMe action', function (): void {
    it('returns MeData with stack details when the user has a stack', function (): void {
        $stack = Stack::factory()->create(['name' => 'Acme Planning']);
        $user = User::factory()->stackAdmin()->create([
            'stack_id' => $stack->id,
            'name' => 'Jane Admin',
            'email' => 'jane.'.uniqid().'@example.com',
            'is_admin' => false,
        ]);

        $result = app(GetMe::class)->handle($user);

        expect($result)->toBeInstanceOf(MeData::class);
        expect($result->name)->toBe('Jane Admin');
        expect($result->email)->toBe($user->email);
        expect($result->is_admin)->toBeFalse();
        expect($result->two_factor_enabled)->toBeFalse();
        expect($result->has_stack)->toBeTrue();
        expect($result->stack_role)->toBe(StackRole::Admin);
        expect($result->stack)->toBeInstanceOf(MeStackData::class);
        expect($result->stack?->public_id)->toBe($stack->public_id);
        expect($result->stack?->name)->toBe('Acme Planning');
    });

    it('returns null stack fields when the user has no stack', function (): void {
        $user = User::factory()->create(['stack_id' => null]);

        $result = app(GetMe::class)->handle($user);

        expect($result->has_stack)->toBeFalse();
        expect($result->stack)->toBeNull();
        expect($result->stack_role)->toBeNull();
    });

    it('returns email_verified_at as ISO8601 when verified', function (): void {
        $verifiedAt = now()->startOfSecond();
        $user = User::factory()->create(['email_verified_at' => $verifiedAt]);

        $result = app(GetMe::class)->handle($user);

        expect($result->email_verified_at)->toBe($verifiedAt->toIso8601String());
    });

    it('returns null email_verified_at when unverified', function (): void {
        $user = User::factory()->unverified()->create();

        $result = app(GetMe::class)->handle($user);

        expect($result->email_verified_at)->toBeNull();
    });

    it('reflects two_factor_enabled when two-factor authentication is configured', function (): void {
        $user = User::factory()->withTwoFactor()->create();

        $result = app(GetMe::class)->handle($user);

        expect($result->two_factor_enabled)->toBeTrue();
    });
});
