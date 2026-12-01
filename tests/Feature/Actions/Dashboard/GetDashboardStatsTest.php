<?php

use App\Actions\Dashboard\GetDashboardStats;
use App\Enums\StatusType;
use App\Models\Container;
use App\Models\Stack;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\Todo;
use App\Models\User;

describe('GetDashboardStats action', function (): void {
    it('returns assigned active tasks for the current user', function (): void {
        $fixture = taskFixture();
        $assigned = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'title' => 'Assigned task',
            'due_date' => now()->addDay()->toDateString(),
        ]);
        $assigned->assignees()->attach($fixture['user']->id);

        Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'title' => 'Unassigned task',
        ]);

        $result = app(GetDashboardStats::class)->handle($fixture['user']);

        expect($result->assigned_tasks)->toHaveCount(1);
        expect($result->assigned_tasks[0]->public_id)->toBe($assigned->public_id);
        expect($result->assigned_tasks[0]->container_name)->toBe($fixture['container']->name);
        expect($result->assigned_tasks[0]->container_public_id)->toBe($fixture['container']->public_id);
        expect($result->assigned_tasks[0]->status_type)->toBe(StatusType::Open);
    });

    it('excludes done tasks from assigned tasks and time allocations', function (): void {
        $fixture = taskFixture();
        $openTask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'time_estimate_minutes' => 60,
        ]);
        $openTask->assignees()->attach($fixture['user']->id);

        $doneTask = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create([
            'time_estimate_minutes' => 120,
        ]);
        $doneTask->assignees()->attach($fixture['user']->id);

        $result = app(GetDashboardStats::class)->handle($fixture['user']);

        expect($result->assigned_tasks)->toHaveCount(1);
        expect($result->assigned_total)->toBe(1);
        expect($result->assigned_tasks[0]->public_id)->toBe($openTask->public_id);
        expect($result->container_time_allocations)->toHaveCount(1);
        expect($result->container_time_allocations[0]->total_minutes)->toBe(60);
    });

    it('excludes closed tasks from assigned tasks and time allocations', function (): void {
        $fixture = taskFixture();
        $closed = Status::factory()->for($fixture['set'])->closed()->create();
        $closedTask = Task::factory()->for($fixture['container'])->for($closed, 'status')->create([
            'time_estimate_minutes' => 90,
        ]);
        $closedTask->assignees()->attach($fixture['user']->id);

        $result = app(GetDashboardStats::class)->handle($fixture['user']);

        expect($result->assigned_tasks)->toHaveCount(0);
        expect($result->container_time_allocations)->toHaveCount(0);
    });

    it('aggregates estimated minutes by main container and computes share percent against the largest bucket', function (): void {
        $stack = Stack::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        $containerA = Container::factory()->create([
            'stack_id' => $stack->id,
            'status_set_id' => $set->id,
            'name' => 'Container A',
        ]);
        $containerB = Container::factory()->create([
            'stack_id' => $stack->id,
            'status_set_id' => $set->id,
            'name' => 'Container B',
        ]);

        $taskA = Task::factory()->for($containerA)->for($open, 'status')->create([
            'time_estimate_minutes' => 120,
        ]);
        $taskB = Task::factory()->for($containerB)->for($open, 'status')->create([
            'time_estimate_minutes' => 60,
        ]);
        $taskA->assignees()->attach($user->id);
        $taskB->assignees()->attach($user->id);

        $result = app(GetDashboardStats::class)->handle($user);

        expect($result->container_time_allocations)->toHaveCount(2);
        expect($result->container_time_allocations[0]->container_name)->toBe('Container A');
        expect($result->container_time_allocations[0]->total_minutes)->toBe(120);
        expect($result->container_time_allocations[0]->share_percent)->toBe(100.0);
        expect($result->container_time_allocations[1]->container_name)->toBe('Container B');
        expect($result->container_time_allocations[1]->total_minutes)->toBe(60);
        expect($result->container_time_allocations[1]->share_percent)->toBe(50.0);
    });

    it('excludes tasks without time estimates from container allocations', function (): void {
        $fixture = taskFixture();
        $estimated = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'time_estimate_minutes' => 45,
        ]);
        $unestimated = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'time_estimate_minutes' => null,
        ]);
        $estimated->assignees()->attach($fixture['user']->id);
        $unestimated->assignees()->attach($fixture['user']->id);

        $result = app(GetDashboardStats::class)->handle($fixture['user']);

        expect($result->assigned_tasks)->toHaveCount(2);
        expect($result->container_time_allocations)->toHaveCount(1);
        expect($result->container_time_allocations[0]->total_minutes)->toBe(45);
    });

    it('limits assigned tasks to fifteen ordered by due date then updated at, and counts them all', function (): void {
        $fixture = taskFixture();

        foreach (range(1, 16) as $index) {
            $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
                'due_date' => now()->addDays($index)->toDateString(),
            ]);
            $task->assignees()->attach($fixture['user']->id);
        }

        $result = app(GetDashboardStats::class)->handle($fixture['user']);

        expect($result->assigned_tasks)->toHaveCount(15);
        expect($result->assigned_total)->toBe(16);
        expect($result->assigned_tasks[0]->due_date)->toBe(now()->addDay()->toDateString());
    });

    it('scopes stack members to containers they can access', function (): void {
        $fixture = stackFixture();
        $open = Status::factory()->for($fixture['set'])->open()->create(['sort_order' => 0]);
        $memberContainer = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);
        $otherContainer = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);
        $memberContainer->users()->attach($fixture['member']->id);

        $visibleTask = Task::factory()->for($memberContainer)->for($open, 'status')->create();
        $hiddenTask = Task::factory()->for($otherContainer)->for($open, 'status')->create();
        $visibleTask->assignees()->attach($fixture['member']->id);
        $hiddenTask->assignees()->attach($fixture['member']->id);

        $result = app(GetDashboardStats::class)->handle($fixture['member']);

        expect($result->assigned_tasks)->toHaveCount(1);
        expect($result->assigned_tasks[0]->public_id)->toBe($visibleTask->public_id);
    });

    it('shows an assigned task under a container the member can see when its main container is hidden', function (): void {
        $fixture = hiddenMainContainerFixture();
        $fixture['task']->update(['time_estimate_minutes' => 45]);
        $fixture['task']->assignees()->attach($fixture['member']->id);

        $result = app(GetDashboardStats::class)->handle($fixture['member']);

        expect($result->assigned_tasks)->toHaveCount(1);
        expect($result->assigned_tasks[0]->container_public_id)->toBe($fixture['visible']->public_id);
        expect($result->assigned_tasks[0]->container_name)->toBe($fixture['visible']->name);
        expect($result->container_time_allocations)->toHaveCount(1);
        expect($result->container_time_allocations[0]->container_public_id)->toBe($fixture['visible']->public_id);
        expect($result->container_time_allocations[0]->total_minutes)->toBe(45);
    });

    it('returns empty collections when the user has no assigned active tasks', function (): void {
        $fixture = taskFixture();

        $result = app(GetDashboardStats::class)->handle($fixture['user']);

        expect($result->assigned_tasks)->toBeEmpty();
        expect($result->container_time_allocations)->toBeEmpty();
        expect($result->todos)->toBeEmpty();
    });

    it('includes open unsnoozed personal todos ordered by deadline', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);

        Todo::factory()->for($user)->completed()->create(['title' => 'Done']);
        Todo::factory()->for($user)->snoozed()->create(['title' => 'Snoozed']);
        Todo::factory()->for($user)->create([
            'title' => 'Later',
            'deadline' => '2026-08-20',
        ]);
        Todo::factory()->for($user)->create([
            'title' => 'Soon',
            'deadline' => '2026-08-10',
        ]);

        $result = app(GetDashboardStats::class)->handle($user);

        expect($result->todos)->toHaveCount(2);
        expect($result->todos[0]->title)->toBe('Soon');
        expect($result->todos[1]->title)->toBe('Later');
    });

    it('limits personal todos to fifteen', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);

        foreach (range(1, 16) as $index) {
            Todo::factory()->for($user)->create([
                'deadline' => now()->addDays($index)->toDateString(),
            ]);
        }

        $result = app(GetDashboardStats::class)->handle($user);

        expect($result->todos)->toHaveCount(15);
    });
});
