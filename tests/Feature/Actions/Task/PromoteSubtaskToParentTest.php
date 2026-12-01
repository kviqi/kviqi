<?php

use App\Actions\Task\PromoteSubtaskToParent;
use App\Models\Task;

describe('PromoteSubtaskToParent action', function (): void {
    it('clears parent_task_id so the subtask becomes a root task in the same container', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        $result = app(PromoteSubtaskToParent::class)->handle($subtask, $fixture['user']);

        expect($result->is_subtask)->toBeFalse();
        expect($result->parent)->toBeNull();
        expect($subtask->fresh()->parent_task_id)->toBeNull();
        expect($subtask->fresh()->container_id)->toBe($fixture['container']->id);
    });

    it('logs a subtask_promoted activity row', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);
        test()->actingAs($fixture['user']);

        app(PromoteSubtaskToParent::class)->handle($subtask, $fixture['user']);

        $log = $subtask->activityLogs()->where('event', 'subtask_promoted')->first();
        expect($log)->not->toBeNull();
        expect($log->user_id)->toBe($fixture['user']->id);
    });

    it('rejects promoting a task that is not a subtask', function (): void {
        $fixture = taskFixture();
        $root = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        expectValidationError(
            fn () => app(PromoteSubtaskToParent::class)->handle($root, $fixture['user']),
            'task',
        );
    });
});
