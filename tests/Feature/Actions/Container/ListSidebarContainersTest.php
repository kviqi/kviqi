<?php

use App\Actions\Container\Data\SidebarContainerData;
use App\Actions\Container\ListSidebarContainers;
use App\Models\Container;
use App\Models\SprintSeries;
use App\Models\Stack;
use App\Models\StatusSet;
use App\Models\User;

describe('ListSidebarContainers action', function (): void {
    it('returns lean sidebar data with sprint series summary', function (): void {
        $fixture = stackFixture();
        $series = SprintSeries::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);

        $container = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'sprint_series_id' => $series->id,
            'name' => 'Sprint Alpha',
        ]);
        $backlog = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'sprint_series_id' => $series->id,
            'sprint_series_role' => 'backlog',
            'name' => 'Series Backlog',
        ]);

        $result = app(ListSidebarContainers::class)->handle($fixture['admin']);

        expect($result->first())->toBeInstanceOf(SidebarContainerData::class);
        expect($result->firstWhere('public_id', $container->public_id))
            ->not->toBeNull()
            ->and($result->firstWhere('public_id', $container->public_id)?->sprint_series?->public_id)
            ->toBe($series->public_id);
        expect($result->firstWhere('public_id', $backlog->public_id)?->sprint_series_role)->toBe('backlog');
    });

    it('returns only member containers for stack members', function (): void {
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

        $publicIds = app(ListSidebarContainers::class)->handle($fixture['member'])->pluck('public_id')->toArray();

        expect($publicIds)->toContain($memberContainer->public_id);
        expect($publicIds)->not->toContain($otherContainer->public_id);
    });

    it('returns only stack containers for stack admins', function (): void {
        $stackA = Stack::factory()->create();
        $stackB = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stackA->id]);
        $setA = StatusSet::factory()->create(['stack_id' => $stackA->id]);
        $setB = StatusSet::factory()->create(['stack_id' => $stackB->id]);
        $containerA = Container::factory()->create(['stack_id' => $stackA->id, 'status_set_id' => $setA->id]);
        Container::factory()->create(['stack_id' => $stackB->id, 'status_set_id' => $setB->id]);

        $publicIds = app(ListSidebarContainers::class)->handle($admin)->pluck('public_id')->toArray();

        expect($publicIds)->toContain($containerA->public_id);
        expect($publicIds)->toHaveCount(1);
    });

    it('orders backlog before sprint containers within the same series', function (): void {
        $fixture = stackFixture();
        $series = SprintSeries::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);
        $sprint = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'sprint_series_id' => $series->id,
            'series_sequence' => 1,
            'name' => 'Sprint One',
        ]);
        $backlog = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'sprint_series_id' => $series->id,
            'sprint_series_role' => 'backlog',
            'name' => 'Series Backlog',
        ]);

        $orderedIds = app(ListSidebarContainers::class)->handle($fixture['admin'])->pluck('public_id')->values();

        expect($orderedIds->search($backlog->public_id))->toBeLessThan($orderedIds->search($sprint->public_id));
    });

    it('orders sprint containers before non-sprint containers for grouping', function (): void {
        $fixture = stackFixture();
        $seriesA = SprintSeries::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);
        $seriesB = SprintSeries::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);

        $firstSprint = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'sprint_series_id' => $seriesA->id,
            'series_sequence' => 1,
            'name' => 'Sprint A-1',
        ]);
        $secondSprint = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'sprint_series_id' => $seriesB->id,
            'series_sequence' => 2,
            'name' => 'Sprint B-2',
        ]);
        $general = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'name' => 'General',
        ]);

        $orderedIds = app(ListSidebarContainers::class)->handle($fixture['admin'])->pluck('public_id')->values();

        expect($orderedIds->search($firstSprint->public_id))->toBeLessThan($orderedIds->search($general->public_id));
        expect($orderedIds->search($secondSprint->public_id))->toBeLessThan($orderedIds->search($general->public_id));
    });

    it('returns all containers for platform admins', function (): void {
        $stackA = Stack::factory()->create();
        $stackB = Stack::factory()->create();
        $admin = User::factory()->create(['is_admin' => true, 'stack_id' => null]);
        $setA = StatusSet::factory()->create(['stack_id' => $stackA->id]);
        $setB = StatusSet::factory()->create(['stack_id' => $stackB->id]);
        $containerA = Container::factory()->create(['stack_id' => $stackA->id, 'status_set_id' => $setA->id]);
        $containerB = Container::factory()->create(['stack_id' => $stackB->id, 'status_set_id' => $setB->id]);

        $publicIds = app(ListSidebarContainers::class)->handle($admin)->pluck('public_id')->toArray();

        expect($publicIds)->toContain($containerA->public_id);
        expect($publicIds)->toContain($containerB->public_id);
    });
});
