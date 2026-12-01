<?php

use App\Actions\Todo\CreateTodoFromComment;
use App\Actions\Todo\Data\CreateTodoFromCommentData;
use App\Actions\Todo\Data\TodoData;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

describe('CreateTodoFromComment action', function (): void {
    it('creates a todo with task_comment_id and task_id', function (): void {
        $fixture = taskFixture();
        $fixture['container']->users()->attach($fixture['user']);

        $task = Task::factory()->create([
            'container_id' => $fixture['container']->id,
            'status_id' => $fixture['open']->id,
            'title' => 'Shared task',
        ]);
        $comment = TaskComment::factory()->create([
            'task_id' => $task->id,
            'user_id' => $fixture['user']->id,
            'body' => 'Turn this into a todo please',
        ]);

        $result = app(CreateTodoFromComment::class)->handle(
            $fixture['user'],
            $comment,
            CreateTodoFromCommentData::from([
                'title' => 'Custom todo title',
                'description' => 'Personal note',
                'deadline' => '2026-08-15',
                'todo_date' => null,
                'remind_at' => null,
            ]),
        );

        expect($result)->toBeInstanceOf(TodoData::class);
        expect($result->title)->toBe('Custom todo title');
        expect($result->description)->toBe('Personal note');
        expect($result->deadline)->toBe('2026-08-15');
        expect($result->comment?->public_id)->toBe($comment->public_id);
        expect($result->task?->public_id)->toBe($task->public_id);

        $todo = Todo::query()->where('public_id', $result->public_id)->firstOrFail();
        expect($todo->task_comment_id)->toBe($comment->id);
        expect($todo->task_id)->toBe($task->id);
        expect($todo->user_id)->toBe($fixture['user']->id);
    });

    it('defaults the title from the comment body', function (): void {
        $fixture = taskFixture();
        $fixture['container']->users()->attach($fixture['user']);

        $task = Task::factory()->create([
            'container_id' => $fixture['container']->id,
            'status_id' => $fixture['open']->id,
        ]);
        $comment = TaskComment::factory()->create([
            'task_id' => $task->id,
            'user_id' => $fixture['user']->id,
            'body' => 'Follow up with the vendor tomorrow',
        ]);

        $result = app(CreateTodoFromComment::class)->handle(
            $fixture['user'],
            $comment,
            CreateTodoFromCommentData::from([]),
        );

        expect($result->title)->toBe('Follow up with the vendor tomorrow');
        expect($result->comment?->public_id)->toBe($comment->public_id);
    });

    it('rejects a duplicate todo for the same user and comment', function (): void {
        $fixture = taskFixture();
        $fixture['container']->users()->attach($fixture['user']);

        $task = Task::factory()->create([
            'container_id' => $fixture['container']->id,
            'status_id' => $fixture['open']->id,
        ]);
        $comment = TaskComment::factory()->create([
            'task_id' => $task->id,
            'user_id' => $fixture['user']->id,
            'body' => 'Duplicate guard',
        ]);

        app(CreateTodoFromComment::class)->handle(
            $fixture['user'],
            $comment,
            CreateTodoFromCommentData::from(['title' => 'First']),
        );

        expectValidationError(
            fn () => app(CreateTodoFromComment::class)->handle(
                $fixture['user'],
                $comment,
                CreateTodoFromCommentData::from(['title' => 'Second']),
            ),
            'task_comment_id',
        );
    });

    it('does not mutate the comment or task when creating a todo', function (): void {
        $fixture = taskFixture();
        $fixture['container']->users()->attach($fixture['user']);

        $task = Task::factory()->create([
            'container_id' => $fixture['container']->id,
            'status_id' => $fixture['open']->id,
            'title' => 'Unchanged task title',
            'description' => 'Unchanged task description',
        ]);
        $comment = TaskComment::factory()->create([
            'task_id' => $task->id,
            'user_id' => $fixture['user']->id,
            'body' => 'Unchanged comment body',
        ]);

        $taskUpdatedAt = $task->updated_at?->toIso8601String();
        $commentUpdatedAt = $comment->updated_at?->toIso8601String();

        app(CreateTodoFromComment::class)->handle(
            $fixture['user'],
            $comment,
            CreateTodoFromCommentData::from([
                'title' => 'Personal todo',
                'description' => 'Only on the todo',
            ]),
        );

        $freshTask = $task->fresh();
        $freshComment = $comment->fresh();

        expect($freshTask->title)->toBe('Unchanged task title');
        expect($freshTask->description)->toBe('Unchanged task description');
        expect($freshComment->body)->toBe('Unchanged comment body');
        expect($freshTask->updated_at?->toIso8601String())->toBe($taskUpdatedAt);
        expect($freshComment->updated_at?->toIso8601String())->toBe($commentUpdatedAt);
    });

    it('allows a different user to create their own todo from the same comment', function (): void {
        $fixture = taskFixture();
        $fixture['container']->users()->attach($fixture['user']);

        $other = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($other);

        $task = Task::factory()->create([
            'container_id' => $fixture['container']->id,
            'status_id' => $fixture['open']->id,
        ]);
        $comment = TaskComment::factory()->create([
            'task_id' => $task->id,
            'user_id' => $fixture['user']->id,
            'body' => 'Shared comment',
        ]);

        $first = app(CreateTodoFromComment::class)->handle(
            $fixture['user'],
            $comment,
            CreateTodoFromCommentData::from(['title' => 'User A todo']),
        );
        $second = app(CreateTodoFromComment::class)->handle(
            $other,
            $comment,
            CreateTodoFromCommentData::from(['title' => 'User B todo']),
        );

        expect($first->public_id)->not->toBe($second->public_id);
        expect(Todo::query()->where('task_comment_id', $comment->id)->count())->toBe(2);
    });

    it('requires create todo policy and task view for meaningful access', function (): void {
        $fixture = stackFixture();
        $open = Status::factory()->for($fixture['set'])->open()->create(['sort_order' => 0]);
        $task = Task::factory()->create([
            'container_id' => $fixture['container']->id,
            'status_id' => $open->id,
        ]);
        TaskComment::factory()->create([
            'task_id' => $task->id,
            'user_id' => $fixture['admin']->id,
            'body' => 'Hidden comment',
        ]);

        expect(Gate::forUser($fixture['member'])->allows('create', Todo::class))->toBeTrue();
        expect(Gate::forUser($fixture['member'])->denies('view', $task))->toBeTrue();
        expect(Gate::forUser($fixture['admin'])->allows('view', $task))->toBeTrue();
    });
});
