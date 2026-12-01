<?php

use App\Actions\Task\CreateSubtask;
use App\Actions\Task\Data\CreateSubtaskData;
use App\Actions\Task\Helpers\TaskSubtaskHelper;
use App\Models\Task;

describe('CreateSubtask action', function (): void {
    it('creates a subtask under a root parent with inherited container and default open status', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $result = app(CreateSubtask::class)->handle($parent, $fixture['user'], createSubtaskData([
            'title' => 'Child '.uniqid(),
        ]));

        $subtask = Task::where('public_id', $result->public_id)->firstOrFail();

        expect($result->is_subtask)->toBeTrue();
        expect($result->parent?->public_id)->toBe($parent->public_id);
        expect($result->status->key)->toBe($fixture['open']->key);
        expect($subtask->parent_task_id)->toBe($parent->id);
        expect($subtask->container_id)->toBe($parent->container_id);
    });

    it('allows a subtask status independent of the parent', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $result = app(CreateSubtask::class)->handle($parent, $fixture['user'], createSubtaskData([
            'status_key' => $fixture['done']->key,
        ]));

        expect($parent->status_id)->toBe($fixture['open']->id);
        expect($result->status->key)->toBe($fixture['done']->key);
    });

    it('appends subtasks with sibling sort_order', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
            'sort_order' => 0,
        ]);

        $result = app(CreateSubtask::class)->handle($parent, $fixture['user'], createSubtaskData());

        expect($result->sort_order)->toBe(1);
    });

    it('rejects creating a subtask under another subtask', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        expectValidationError(
            fn () => app(CreateSubtask::class)->handle($subtask, $fixture['user'], createSubtaskData()),
            'task',
        );
    });

    it('rejects creating more than the maximum number of subtasks per parent', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        for ($i = 0; $i < TaskSubtaskHelper::MAX_SUBTASKS_PER_PARENT; $i++) {
            Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
                'parent_task_id' => $parent->id,
                'sort_order' => $i,
            ]);
        }

        expectValidationError(
            fn () => app(CreateSubtask::class)->handle($parent, $fixture['user'], createSubtaskData()),
            'task',
        );
    });

    it('logs a subtask_created activity row on the child', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        test()->actingAs($fixture['user']);

        $result = app(CreateSubtask::class)->handle($parent, $fixture['user'], createSubtaskData());

        $log = Task::where('public_id', $result->public_id)->firstOrFail()->activityLogs()->where('event', 'subtask_created')->first();
        expect($log)->not->toBeNull();
        expect($log->user_id)->toBe($fixture['user']->id);
    });

    it('validates required title via CreateSubtaskData', function (): void {
        expectValidationError(
            fn () => CreateSubtaskData::validate([
                'type' => 'task',
                'title' => '',
                'description' => null,
                'due_date' => null,
                'status_key' => null,
                'time_estimate_minutes' => null,
                'sprint_points' => null,
                'priority' => null,
                'roi' => null,
                'team_key' => null,
                'assignee_emails' => null,
                'stakeholder_emails' => null,
            ]),
            'title',
        );
    });
});
