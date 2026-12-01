<?php

use App\Actions\Stack\Data\StackUserData;
use App\Actions\Stack\ListStackUsers;
use App\Models\Stack;
use App\Models\User;

describe('ListStackUsers action', function (): void {
    it('returns StackUserData for all users in the admin stack', function (): void {
        $stack = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id, 'name' => 'Z Admin']);
        $member = User::factory()->create(['stack_id' => $stack->id, 'name' => 'A Member']);
        User::factory()->create(); // other stack

        $result = app(ListStackUsers::class)->handle($admin);

        expect($result)->toHaveCount(2);
        expect($result->first())->toBeInstanceOf(StackUserData::class);
        expect($result->pluck('email')->toArray())->toContain($admin->email, $member->email);
    });

    it('orders users by name', function (): void {
        $stack = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id, 'name' => 'Z Admin']);
        User::factory()->create(['stack_id' => $stack->id, 'name' => 'A Member']);
        User::factory()->create(['stack_id' => $stack->id, 'name' => 'M Member']);

        $names = app(ListStackUsers::class)->handle($admin)->pluck('name')->toArray();

        expect($names)->toBe(['A Member', 'M Member', 'Z Admin']);
    });

    it('lists agents but leaves out connected tools', function (): void {
        $stack = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $agent = User::factory()->agent()->create(['stack_id' => $stack->id]);
        User::factory()->integration()->create(['stack_id' => $stack->id]);

        $emails = app(ListStackUsers::class)->handle($admin)->pluck('email')->all();

        expect($emails)->toEqualCanonicalizing([$admin->email, $agent->email]);
    });
});
