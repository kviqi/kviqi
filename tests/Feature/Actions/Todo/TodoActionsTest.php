<?php

use App\Actions\Task\CreateTask;
use App\Actions\Todo\CompleteTodo;
use App\Actions\Todo\CreateTodo;
use App\Actions\Todo\Data\CreateTodoData;
use App\Actions\Todo\Data\ListTodosData;
use App\Actions\Todo\Data\TodoData;
use App\Actions\Todo\Data\UpdateTodoData;
use App\Actions\Todo\DeleteTodo;
use App\Actions\Todo\GetTodo;
use App\Actions\Todo\ListTodos;
use App\Actions\Todo\ReopenTodo;
use App\Actions\Todo\UpdateTodo;
use App\Enums\TodoSort;
use App\Models\Container;
use App\Models\Stack;
use App\Models\Status;
use App\Models\Task;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

describe('CreateTodo action', function (): void {
    it('creates a standalone todo with optional fields', function (): void {
        $fixture = stackFixture();

        $result = app(CreateTodo::class)->handle($fixture['admin'], CreateTodoData::from([
            'title' => 'Call supplier',
            'description' => 'Ask about delivery',
            'deadline' => '2026-08-10',
            'todo_date' => '2026-08-08',
            'remind_at' => '2026-08-08T09:00:00+00:00',
            'task_public_id' => null,
        ]));

        expect($result)->toBeInstanceOf(TodoData::class);
        expect($result->title)->toBe('Call supplier');
        expect($result->description)->toBe('Ask about delivery');
        expect($result->deadline)->toBe('2026-08-10');
        expect($result->todo_date)->toBe('2026-08-08');
        expect($result->task)->toBeNull();
        expect(Todo::query()->where('public_id', $result->public_id)->exists())->toBeTrue();
    });

    it('creates a task-linked todo with default title from the task', function (): void {
        $fixture = taskFixture();
        $fixture['container']->users()->attach($fixture['user']);

        $task = app(CreateTask::class)->handle($fixture['user'], createTaskData($fixture['container'], [
            'title' => 'Shared task title',
        ]));

        $result = app(CreateTodo::class)->handle($fixture['user'], CreateTodoData::from([
            'title' => null,
            'description' => 'Personal note about this task',
            'deadline' => '2026-08-12',
            'todo_date' => null,
            'remind_at' => null,
            'task_public_id' => $task->public_id,
        ]));

        expect($result->title)->toBe('Shared task title');
        expect($result->description)->toBe('Personal note about this task');
        expect($result->task?->public_id)->toBe($task->public_id);
    });

    it('rejects duplicate task links for the same user', function (): void {
        $fixture = taskFixture();
        $fixture['container']->users()->attach($fixture['user']);

        $task = Task::factory()->create([
            'container_id' => $fixture['container']->id,
            'status_id' => $fixture['open']->id,
        ]);

        app(CreateTodo::class)->handle($fixture['user'], CreateTodoData::from([
            'title' => 'First link',
            'description' => null,
            'deadline' => null,
            'todo_date' => null,
            'remind_at' => null,
            'task_public_id' => $task->public_id,
        ]));

        expectValidationError(
            fn () => app(CreateTodo::class)->handle($fixture['user'], CreateTodoData::from([
                'title' => 'Second link',
                'description' => null,
                'deadline' => null,
                'todo_date' => null,
                'remind_at' => null,
                'task_public_id' => $task->public_id,
            ])),
            'task_public_id',
        );
    });

    it('rejects linking a task the user cannot view', function (): void {
        $fixture = stackFixture();
        $otherContainer = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);
        $open = Status::factory()->for($fixture['set'])->open()->create(['sort_order' => 0]);
        $task = Task::factory()->create([
            'container_id' => $otherContainer->id,
            'status_id' => $open->id,
        ]);

        expectValidationError(
            fn () => app(CreateTodo::class)->handle($fixture['member'], CreateTodoData::from([
                'title' => 'Should fail',
                'description' => null,
                'deadline' => null,
                'todo_date' => null,
                'remind_at' => null,
                'task_public_id' => $task->public_id,
            ])),
            'task_public_id',
        );
    });
});

describe('ListTodos action', function (): void {
    it('returns open, unsnoozed todos sorted by deadline then created_at', function (): void {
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
        Todo::factory()->for($user)->create([
            'title' => 'Soon deadline',
            'deadline' => '2026-08-10',
        ]);
        Todo::factory()->for($user)->completed()->create(['title' => 'Done']);
        Todo::factory()->for($user)->snoozed()->create(['title' => 'Snoozed']);

        $result = app(ListTodos::class)->handle($user, ListTodosData::from([]));

        expect($result)->toHaveCount(3);
        expect($result->pluck('title')->all())->toBe([
            'Soon deadline',
            'Later deadline',
            'No deadline',
        ]);
    });

    it('includes completed and snoozed todos when requested', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);

        Todo::factory()->for($user)->completed()->create(['title' => 'Done']);
        Todo::factory()->for($user)->snoozed()->create(['title' => 'Snoozed']);

        $result = app(ListTodos::class)->handle($user, ListTodosData::from([
            'include_completed' => true,
            'include_snoozed' => true,
        ]));

        expect($result->pluck('title')->all())->toContain('Done', 'Snoozed');
    });

    it('sorts by created_at when requested', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);

        $older = Todo::factory()->for($user)->create([
            'title' => 'Older',
            'created_at' => now()->subDays(2),
        ]);
        $newer = Todo::factory()->for($user)->create([
            'title' => 'Newer',
            'created_at' => now()->subDay(),
        ]);

        $asc = app(ListTodos::class)->handle($user, ListTodosData::from([
            'sort' => TodoSort::CreatedAtAsc,
        ]));
        $desc = app(ListTodos::class)->handle($user, ListTodosData::from([
            'sort' => TodoSort::CreatedAtDesc,
        ]));

        expect($asc->first()?->public_id)->toBe($older->public_id);
        expect($desc->first()?->public_id)->toBe($newer->public_id);
    });

    it('returns only future-remind_at todos when only_snoozed is true', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);

        Todo::factory()->for($user)->create(['title' => 'No remind']);
        Todo::factory()->for($user)->create([
            'title' => 'Past remind',
            'remind_at' => now()->subHour(),
        ]);
        Todo::factory()->for($user)->snoozed()->create(['title' => 'Upcoming']);

        $result = app(ListTodos::class)->handle($user, ListTodosData::from([
            'only_snoozed' => true,
        ]));

        expect($result)->toHaveCount(1);
        expect($result->first()?->title)->toBe('Upcoming');
    });

    it('excludes null and past remind_at todos when only_snoozed is true', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);

        Todo::factory()->for($user)->create([
            'title' => 'Null remind',
            'remind_at' => null,
        ]);
        Todo::factory()->for($user)->create([
            'title' => 'Due now',
            'remind_at' => now()->subSecond(),
        ]);
        $upcoming = Todo::factory()->for($user)->create([
            'title' => 'Future remind',
            'remind_at' => now()->addHours(2),
        ]);

        $result = app(ListTodos::class)->handle($user, ListTodosData::from([
            'only_snoozed' => true,
        ]));

        expect($result)->toHaveCount(1);
        expect($result->first()?->public_id)->toBe($upcoming->public_id);
    });

    it('excludes completed upcoming todos by default and includes them when requested', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);

        Todo::factory()->for($user)->snoozed()->create(['title' => 'Open upcoming']);
        Todo::factory()->for($user)->snoozed()->completed()->create(['title' => 'Done upcoming']);

        $default = app(ListTodos::class)->handle($user, ListTodosData::from([
            'only_snoozed' => true,
        ]));
        $withCompleted = app(ListTodos::class)->handle($user, ListTodosData::from([
            'only_snoozed' => true,
            'include_completed' => true,
        ]));

        expect($default->pluck('title')->all())->toBe(['Open upcoming']);
        expect($withCompleted->pluck('title')->all())->toContain('Open upcoming', 'Done upcoming');
        expect($withCompleted)->toHaveCount(2);
    });

    it('orders only_snoozed results by remind_at ascending', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);

        Todo::factory()->for($user)->create([
            'title' => 'Later remind',
            'remind_at' => now()->addDays(3),
        ]);
        Todo::factory()->for($user)->create([
            'title' => 'Sooner remind',
            'remind_at' => now()->addHours(2),
        ]);
        Todo::factory()->for($user)->create([
            'title' => 'Middle remind',
            'remind_at' => now()->addDay(),
        ]);

        $result = app(ListTodos::class)->handle($user, ListTodosData::from([
            'only_snoozed' => true,
        ]));

        expect($result->pluck('title')->all())->toBe([
            'Sooner remind',
            'Middle remind',
            'Later remind',
        ]);
    });

    it('does not return other users todos when only_snoozed is true', function (): void {
        $stack = Stack::factory()->create();
        $user = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $other = User::factory()->create(['stack_id' => $stack->id]);

        Todo::factory()->for($user)->snoozed()->create(['title' => 'Mine']);
        Todo::factory()->for($other)->snoozed()->create(['title' => 'Theirs']);

        $result = app(ListTodos::class)->handle($user, ListTodosData::from([
            'only_snoozed' => true,
        ]));

        expect($result)->toHaveCount(1);
        expect($result->first()?->title)->toBe('Mine');
    });
});

describe('UpdateTodo action', function (): void {
    it('updates personal fields and remind_at', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);
        $todo = Todo::factory()->for($user)->create(['title' => 'Old title']);

        $result = app(UpdateTodo::class)->handle($user, $todo, UpdateTodoData::from([
            'title' => 'New title',
            'description' => 'Updated note',
            'deadline' => '2026-09-01',
            'todo_date' => '2026-08-30',
            'remind_at' => '2026-08-30T09:00:00+00:00',
            'task_public_id' => null,
        ]));

        expect($result->title)->toBe('New title');
        expect($result->description)->toBe('Updated note');
        expect($result->deadline)->toBe('2026-09-01');
    });
});

describe('CompleteTodo and ReopenTodo actions', function (): void {
    it('marks a todo completed and can reopen it', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);
        $todo = Todo::factory()->for($user)->create();

        $completed = app(CompleteTodo::class)->handle($todo);
        expect($completed->is_completed)->toBeTrue();
        expect($completed->completed_at)->not->toBeNull();

        $reopened = app(ReopenTodo::class)->handle($todo->fresh());
        expect($reopened->is_completed)->toBeFalse();
        expect($reopened->completed_at)->toBeNull();
    });
});

describe('GetTodo and DeleteTodo actions', function (): void {
    it('returns a single todo payload', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);
        $todo = Todo::factory()->for($user)->create(['title' => 'Show me']);

        $result = app(GetTodo::class)->handle($todo);

        expect($result->public_id)->toBe($todo->public_id);
        expect($result->title)->toBe('Show me');
    });

    it('deletes a todo', function (): void {
        $user = User::factory()->stackAdmin()->create(['stack_id' => Stack::factory()->create()->id]);
        $todo = Todo::factory()->for($user)->create();

        app(DeleteTodo::class)->handle($todo);

        expect(Todo::query()->whereKey($todo->id)->exists())->toBeFalse();
    });
});

describe('Todo ownership', function (): void {
    it('does not allow updating another users todo through policy', function (): void {
        $stack = Stack::factory()->create();
        $owner = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $other = User::factory()->create(['stack_id' => $stack->id]);
        $todo = Todo::factory()->for($owner)->create();

        expect(Gate::forUser($other)->allows('update', $todo))->toBeFalse();
        expect(Gate::forUser($owner)->allows('update', $todo))->toBeTrue();
    });
});
