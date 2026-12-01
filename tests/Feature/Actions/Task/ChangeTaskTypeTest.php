<?php

use App\Actions\Task\ChangeTaskType;
use App\Actions\Task\Data\ChangeTaskTypeData;
use App\Enums\TaskType;
use App\Events\StackWorkspaceChanged;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

describe('ChangeTaskType action', function (): void {
    it('changes the type and returns TaskData', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create(['type' => TaskType::Task]);

        $result = app(ChangeTaskType::class)->handle(
            $task,
            ChangeTaskTypeData::from(['type' => 'bug']),
            $fixture['user'],
        );

        expect($result->type)->toBe(TaskType::Bug);
        expect($task->fresh()->type)->toBe(TaskType::Bug);
    });

    it('ignores other fields in the payload and keeps the task\'s other values', function (): void {
        $fixture = taskFixture();
        $assignee = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $stakeholder = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $task = Task::factory()
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create(['type' => TaskType::Task, 'title' => 'Original title', 'sort_order' => 4]);
        $task->assignees()->attach($assignee);
        $task->stakeholders()->attach($stakeholder);

        app(ChangeTaskType::class)->handle(
            $task,
            ChangeTaskTypeData::from([
                'type' => 'idea',
                'title' => 'Stale title',
                'status_key' => $fixture['done']->key,
                'assignee_emails' => [],
                'stakeholder_emails' => [],
            ]),
            $fixture['user'],
        );

        $task = $task->fresh();
        expect($task->type)->toBe(TaskType::Idea);
        expect($task->title)->toBe('Original title');
        expect($task->status_id)->toBe($fixture['open']->id);
        expect($task->sort_order)->toBe(4);
        expect($task->assignees()->pluck('users.id')->all())->toBe([$assignee->id]);
        expect($task->stakeholders()->pluck('users.id')->all())->toBe([$stakeholder->id]);
    });

    it('broadcasts the change on the task\'s stack channel', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()
            ->for($fixture['container'])
            ->for($fixture['open'], 'status')
            ->create(['type' => TaskType::Task]);
        Event::fake([StackWorkspaceChanged::class]);

        app(ChangeTaskType::class)->handle(
            $task,
            ChangeTaskTypeData::from(['type' => 'notes']),
            $fixture['user'],
        );

        Event::assertDispatched(
            StackWorkspaceChanged::class,
            fn (StackWorkspaceChanged $event): bool => $event->stackPublicId === $fixture['stack']->public_id
                && $event->subject === 'task'
                && $event->publicId === $task->public_id,
        );
    });

    it('rejects a type outside the allowed values', function (): void {
        try {
            ChangeTaskTypeData::validate(['type' => 'epic']);
        } catch (ValidationException $exception) {
            expect($exception->errors())->toHaveKey('type');

            return;
        }

        $this->fail('Expected a ValidationException for an invalid type.');
    });

    it('requires a type', function (): void {
        expect(fn () => ChangeTaskTypeData::validate([]))
            ->toThrow(ValidationException::class);
    });
});
