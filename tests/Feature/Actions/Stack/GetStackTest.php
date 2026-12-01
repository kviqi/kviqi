<?php

use App\Actions\Stack\Data\StackData;
use App\Actions\Stack\GetStack;
use App\Models\Stack;
use App\Models\User;

describe('GetStack action', function (): void {
    it('returns StackData for the authenticated user stack', function (): void {
        $stack = Stack::factory()->create(['name' => 'Acme Planning']);
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);

        $result = app(GetStack::class)->handle($user);

        expect($result)->toBeInstanceOf(StackData::class);
        expect($result->public_id)->toBe($stack->public_id);
        expect($result->name)->toBe('Acme Planning');
        expect($result->created_at)->toBe($stack->created_at->toIso8601String());
    });
});
