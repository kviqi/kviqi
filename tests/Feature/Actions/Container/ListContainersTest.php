<?php

use App\Actions\Container\Data\ContainerData;
use App\Actions\Container\ListContainers;
use App\Enums\ContainerType;
use App\Enums\ContainerVisibility;
use App\Models\Container;
use App\Models\Stack;
use App\Models\StatusSet;
use App\Models\User;

describe('ListContainers action', function (): void {
    it('returns ContainerData instances with public_id', function (): void {
        $fixture = stackFixture();
        Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);

        $result = app(ListContainers::class)->handle($fixture['admin']);

        expect($result->first())->toBeInstanceOf(ContainerData::class);
        expect($result->first()->public_id)->toHaveLength(8);
    });

    it('filters by type', function (): void {
        $fixture = stackFixture();

        $listContainer = Container::factory()->list()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);
        $sprintContainer = Container::factory()->sprint()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);

        $result = app(ListContainers::class)->handle($fixture['admin'], ContainerType::List);
        $publicIds = $result->pluck('public_id')->toArray();

        expect($publicIds)->toContain($listContainer->public_id);
        expect($publicIds)->not->toContain($sprintContainer->public_id);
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

        $publicIds = app(ListContainers::class)->handle($fixture['member'])->pluck('public_id')->toArray();

        expect($publicIds)->toContain($memberContainer->public_id);
        expect($publicIds)->not->toContain($otherContainer->public_id);
    });

    it('includes stack-visible containers for members who are not invited', function (): void {
        $fixture = stackFixture();
        $openContainer = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'visibility' => ContainerVisibility::Stack,
        ]);

        $publicIds = app(ListContainers::class)->handle($fixture['member'])->pluck('public_id')->toArray();

        expect($publicIds)->toContain($openContainer->public_id);
        expect($publicIds)->not->toContain($fixture['container']->public_id);
    });

    it('excludes containers from other stacks', function (): void {
        $stackA = Stack::factory()->create();
        $stackB = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stackA->id]);
        $setA = StatusSet::factory()->create(['stack_id' => $stackA->id]);
        $setB = StatusSet::factory()->create(['stack_id' => $stackB->id]);
        $containerA = Container::factory()->create(['stack_id' => $stackA->id, 'status_set_id' => $setA->id]);
        Container::factory()->create(['stack_id' => $stackB->id, 'status_set_id' => $setB->id]);

        $publicIds = app(ListContainers::class)->handle($admin)->pluck('public_id')->toArray();

        expect($publicIds)->toContain($containerA->public_id);
        expect($publicIds)->toHaveCount(1);
    });
});
