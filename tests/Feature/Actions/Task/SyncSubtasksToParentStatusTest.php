<?php

use App\Actions\Task\SyncSubtasksToParentStatus;
use App\Models\Task;

describe('SyncSubtasksToParentStatus action', function (): void {
    it('sets every direct subtask status to the parent current status', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create();
        $subtaskA = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);
        $subtaskB = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        app(SyncSubtasksToParentStatus::class)->handle($parent, $fixture['user']);

        expect($subtaskA->fresh()->status_id)->toBe($fixture['done']->id);
        expect($subtaskB->fresh()->status_id)->toBe($fixture['done']->id);
    });

    it('is a no-op update for subtasks that already match the parent status', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create([
            'parent_task_id' => $parent->id,
            'sort_order' => 3,
        ]);

        app(SyncSubtasksToParentStatus::class)->handle($parent, $fixture['user']);

        expect($subtask->fresh()->status_id)->toBe($fixture['done']->id);
        expect($subtask->fresh()->sort_order)->toBe(3);
    });

    it('logs a subtasks_status_synced activity row on the parent', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create();
        Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);
        test()->actingAs($fixture['user']);

        app(SyncSubtasksToParentStatus::class)->handle($parent, $fixture['user']);

        $log = $parent->activityLogs()->where('event', 'subtasks_status_synced')->first();
        expect($log)->not->toBeNull();
        expect($log->user_id)->toBe($fixture['user']->id);
    });

    it('rejects syncing from a subtask instead of a root parent', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        expectValidationError(
            fn () => app(SyncSubtasksToParentStatus::class)->handle($subtask, $fixture['user']),
            'task',
        );
    });
});
