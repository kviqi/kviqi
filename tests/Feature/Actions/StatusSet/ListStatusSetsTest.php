<?php

use App\Actions\StatusSet\Data\StatusSetData;
use App\Actions\StatusSet\ListStatusSets;
use App\Models\Container;
use App\Models\Stack;
use App\Models\StatusSet;
use App\Models\User;

describe('ListStatusSets action', function (): void {
    it('returns StatusSetData instances scoped to the user stack', function (): void {
        $stack = Stack::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);

        $result = app(ListStatusSets::class)->handle($user);

        expect($result->first())->toBeInstanceOf(StatusSetData::class);
        expect($result->pluck('key')->toArray())->toContain($set->key);
    });

    it('includes containers that use the set', function (): void {
        $set = StatusSet::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $set->stack_id]);
        $container = Container::factory()->create([
            'stack_id' => $set->stack_id,
            'status_set_id' => $set->id,
            'name' => 'Planning',
        ]);

        $listed = app(ListStatusSets::class)->handle($user, withContainers: true)->firstWhere('key', $set->key);

        expect($listed)->not->toBeNull();
        expect($listed->containers->toCollection()->pluck('public_id')->all())->toBe([
            $container->public_id,
        ]);
    });
});
