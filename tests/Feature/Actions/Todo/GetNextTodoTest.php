<?php

use App\Actions\Todo\Data\NextTodoData;
use App\Actions\Todo\GetNextTodo;
use App\Models\Stack;
use App\Models\Task;
use App\Models\Todo;
use App\Models\User;

describe('GetNextTodo action', function (): void {
    it('returns null when the user has no open unsnoozed todos', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);

        Todo::factory()->for($user)->completed()->create(['title' => 'Done']);
        Todo::factory()->for($user)->snoozed()->create(['title' => 'Snoozed']);

        $result = app(GetNextTodo::class)->handle($user);

        expect($result)->toBeNull();
    });

    it('returns the soonest-deadline open todo with null deadlines last', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);

        Todo::factory()->for($user)->create([
            'title' => 'No deadline',
            'deadline' => null,
            'created_at' => now()->subDay(),
        ]);
        Todo::factory()->for($user)->create([
            'title' => 'Later deadline',
            'deadline' => '2026-08-20',
        ]);
        $soonest = Todo::factory()->for($user)->create([
            'title' => 'Soon deadline',
            'deadline' => '2026-08-10',
        ]);

        $result = app(GetNextTodo::class)->handle($user);

        expect($result)->toBeInstanceOf(NextTodoData::class);
        expect($result->public_id)->toBe($soonest->public_id);
        expect($result->title)->toBe('Soon deadline');
    });

    it('excludes completed todos', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);

        Todo::factory()->for($user)->completed()->create([
            'title' => 'Completed soon',
            'deadline' => '2026-08-01',
        ]);
        $open = Todo::factory()->for($user)->create([
            'title' => 'Open later',
            'deadline' => '2026-08-20',
        ]);

        $result = app(GetNextTodo::class)->handle($user);

        expect($result?->public_id)->toBe($open->public_id);
        expect($result?->title)->toBe('Open later');
    });

    it('excludes snoozed todos', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);

        Todo::factory()->for($user)->snoozed()->create([
            'title' => 'Snoozed soon',
            'deadline' => '2026-08-01',
        ]);
        $open = Todo::factory()->for($user)->create([
            'title' => 'Open later',
            'deadline' => '2026-08-20',
        ]);

        $result = app(GetNextTodo::class)->handle($user);

        expect($result?->public_id)->toBe($open->public_id);
        expect($result?->title)->toBe('Open later');
    });

    it('returns NextTodoData with null task when standalone', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);
        $todo = Todo::factory()->for($user)->create([
            'title' => 'Next up',
            'description' => 'Should not appear on NextTodoData',
            'deadline' => '2026-08-10',
        ]);

        $result = app(GetNextTodo::class)->handle($user);

        expect($result)->toBeInstanceOf(NextTodoData::class);
        expect($result->public_id)->toBe($todo->public_id);
        expect($result->title)->toBe('Next up');
        expect($result->task)->toBeNull();
    });

    it('includes the linked task summary when the next todo is task-linked', function (): void {
        $fixture = taskFixture();
        $fixture['container']->users()->attach($fixture['user']);
        $fixture['container']->update(['name' => 'Sprint Alpha']);

        $task = Task::factory()->create([
            'container_id' => $fixture['container']->id,
            'status_id' => $fixture['open']->id,
            'title' => 'Shared booking task',
        ]);

        Todo::factory()->for($fixture['user'])->create([
            'title' => 'Book meeting about this',
            'task_id' => $task->id,
            'deadline' => '2026-08-10',
        ]);

        $result = app(GetNextTodo::class)->handle($fixture['user']);

        expect($result?->task)->not->toBeNull();
        expect($result?->task?->public_id)->toBe($task->public_id);
        expect($result?->task?->title)->toBe('Shared booking task');
        expect($result?->task?->main_container->name)->toBe('Sprint Alpha');
    });
});
