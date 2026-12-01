<?php

use App\Actions\Team\Data\TeamData;
use App\Actions\Team\ListTeams;
use App\Models\Stack;
use App\Models\Team;
use App\Models\User;

describe('ListTeams action', function (): void {
    it('returns a collection of TeamData objects for the user stack', function (): void {
        $stack = Stack::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $team = Team::factory()->create(['stack_id' => $stack->id]);

        $result = app(ListTeams::class)->handle($user);

        expect($result)->not->toBeEmpty();
        expect($result->first())->toBeInstanceOf(TeamData::class);
        expect($result->pluck('key'))->toContain($team->key);
    });

    it('returns teams ordered by name', function (): void {
        $stack = Stack::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $prefix = uniqid();
        Team::factory()->create(['stack_id' => $stack->id, 'name' => "{$prefix}_Z Team"]);
        Team::factory()->create(['stack_id' => $stack->id, 'name' => "{$prefix}_A Team"]);
        Team::factory()->create(['stack_id' => $stack->id, 'name' => "{$prefix}_M Team"]);

        $result = app(ListTeams::class)->handle($user);

        $filtered = $result->filter(fn ($t) => str_starts_with($t->name, $prefix))->values();

        expect($filtered[0]->name)->toBe("{$prefix}_A Team");
        expect($filtered[1]->name)->toBe("{$prefix}_M Team");
        expect($filtered[2]->name)->toBe("{$prefix}_Z Team");
    });

    it('excludes teams from other stacks', function (): void {
        $stackA = Stack::factory()->create();
        $stackB = Stack::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stackA->id]);
        $teamA = Team::factory()->create(['stack_id' => $stackA->id]);
        Team::factory()->create(['stack_id' => $stackB->id]);

        $keys = app(ListTeams::class)->handle($user)->pluck('key')->toArray();

        expect($keys)->toContain($teamA->key);
        expect($keys)->toHaveCount(1);
    });
});
