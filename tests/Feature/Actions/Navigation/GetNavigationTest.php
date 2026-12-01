<?php

use App\Actions\Container\Data\SidebarContainerData;
use App\Actions\Navigation\Data\NavigationData;
use App\Actions\Navigation\Data\NavigationStatusSetData;
use App\Actions\Navigation\GetNavigation;
use App\Models\Container;
use App\Models\Status;
use App\Models\StatusSet;

describe('GetNavigation action', function (): void {
    it('returns NavigationData with containers and lean status sets', function (): void {
        $fixture = stackFixture();

        $result = app(GetNavigation::class)->handle($fixture['admin']);

        expect($result)->toBeInstanceOf(NavigationData::class);
        expect($result->containers->first())->toBeInstanceOf(SidebarContainerData::class);
        expect(collect($result->containers)->pluck('public_id')->toArray())
            ->toContain($fixture['container']->public_id);

        expect($result->status_sets->first())->toBeInstanceOf(NavigationStatusSetData::class);
        expect(collect($result->status_sets)->pluck('key')->toArray())
            ->toContain($fixture['set']->key);

        $leanSet = $result->status_sets->first(
            fn (NavigationStatusSetData $statusSet): bool => $statusSet->key === $fixture['set']->key,
        );
        expect($leanSet)->toBeInstanceOf(NavigationStatusSetData::class);
        expect($leanSet->name)->toBe($fixture['set']->name);
        expect(array_keys($leanSet->toArray()))->toBe(['key', 'name', 'statuses']);
    });

    it('returns only member-assigned containers for stack members', function (): void {
        $fixture = stackFixture();
        $memberContainer = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);
        $otherContainer = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);
        $memberContainer->users()->attach($fixture['member']);

        $publicIds = collect(app(GetNavigation::class)->handle($fixture['member'])->containers)
            ->pluck('public_id')
            ->toArray();

        expect($publicIds)->toContain($memberContainer->public_id);
        expect($publicIds)->not->toContain($otherContainer->public_id);
        expect($publicIds)->not->toContain($fixture['container']->public_id);
    });

    it('includes status sets scoped to the user stack with their status colors in sort order', function (): void {
        $fixture = stackFixture();
        $otherStackSet = StatusSet::factory()->create(['name' => 'Other Stack Set']);
        $done = Status::factory()->for($fixture['set'])->done()->create(['sort_order' => 2, 'color' => '#22C55E']);
        $open = Status::factory()->for($fixture['set'])->open()->create(['sort_order' => 1, 'color' => null]);

        $result = app(GetNavigation::class)->handle($fixture['admin']);

        $keys = collect($result->status_sets)->pluck('key')->toArray();

        expect($keys)->toContain($fixture['set']->key);
        expect($keys)->not->toContain($otherStackSet->key);

        $set = collect($result->status_sets)->firstWhere('key', $fixture['set']->key);
        expect($set['statuses'])->toBe([
            ['key' => $open->key, 'color' => null],
            ['key' => $done->key, 'color' => '#22C55E'],
        ]);
    });
});
