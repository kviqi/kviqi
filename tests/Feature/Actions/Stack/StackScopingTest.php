<?php

use App\Actions\Container\ListContainers;
use App\Actions\StatusSet\ListStatusSets;
use App\Actions\Task\ListTasks;
use App\Actions\Team\ListTeams;
use App\Models\Container;
use App\Models\Stack;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;

describe('stack scoping in list actions', function (): void {
    it('ListContainers returns only containers from the user stack', function (): void {
        $stackA = Stack::factory()->create();
        $stackB = Stack::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stackA->id]);

        $setA = StatusSet::factory()->create(['stack_id' => $stackA->id]);
        $setB = StatusSet::factory()->create(['stack_id' => $stackB->id]);
        $containerA = Container::factory()->create(['stack_id' => $stackA->id, 'status_set_id' => $setA->id]);
        Container::factory()->create(['stack_id' => $stackB->id, 'status_set_id' => $setB->id]);

        $ids = app(ListContainers::class)->handle($user)->pluck('public_id')->toArray();

        expect($ids)->toContain($containerA->public_id);
        expect($ids)->toHaveCount(1);
    });

    it('ListTasks returns only tasks from the user stack', function (): void {
        $stackA = Stack::factory()->create();
        $stackB = Stack::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stackA->id]);

        $setA = StatusSet::factory()->create(['stack_id' => $stackA->id]);
        $setB = StatusSet::factory()->create(['stack_id' => $stackB->id]);
        $openA = Status::factory()->for($setA)->open()->create(['sort_order' => 0]);
        $openB = Status::factory()->for($setB)->open()->create(['sort_order' => 0]);
        $containerA = Container::factory()->create(['stack_id' => $stackA->id, 'status_set_id' => $setA->id]);
        $containerB = Container::factory()->create(['stack_id' => $stackB->id, 'status_set_id' => $setB->id]);
        $taskA = Task::factory()->for($containerA)->for($openA, 'status')->create();
        Task::factory()->for($containerB)->for($openB, 'status')->create();

        $ids = collect(app(ListTasks::class)->handle($user)->items())->pluck('public_id')->toArray();

        expect($ids)->toContain($taskA->public_id);
        expect($ids)->toHaveCount(1);
    });

    it('ListTeams returns only teams from the user stack', function (): void {
        $stackA = Stack::factory()->create();
        $stackB = Stack::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stackA->id]);

        $teamA = Team::factory()->create(['stack_id' => $stackA->id]);
        Team::factory()->create(['stack_id' => $stackB->id]);

        $keys = app(ListTeams::class)->handle($user)->pluck('key')->toArray();

        expect($keys)->toContain($teamA->key);
        expect($keys)->toHaveCount(1);
    });

    it('ListStatusSets returns only status sets from the user stack', function (): void {
        $stackA = Stack::factory()->create();
        $stackB = Stack::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stackA->id]);

        $setA = StatusSet::factory()->create(['stack_id' => $stackA->id]);
        StatusSet::factory()->create(['stack_id' => $stackB->id]);

        $keys = app(ListStatusSets::class)->handle($user)->pluck('key')->toArray();

        expect($keys)->toContain($setA->key);
        expect($keys)->toHaveCount(1);
    });
});
