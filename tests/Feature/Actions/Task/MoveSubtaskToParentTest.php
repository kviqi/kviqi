<?php

use App\Actions\Task\Data\MoveSubtaskToParentData;
use App\Actions\Task\MoveSubtaskToParent;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

describe('MoveSubtaskToParent action', function (): void {
    it('reparents a subtask to another root task in the same container', function (): void {
        $fixture = taskFixture();
        $oldParent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $newParent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $oldParent->id,
            'sort_order' => 0,
        ]);
        Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $newParent->id,
            'sort_order' => 0,
        ]);

        $result = app(MoveSubtaskToParent::class)->handle(
            $subtask,
            MoveSubtaskToParentData::from(['parent_task_public_id' => $newParent->public_id]),
            $fixture['user'],
        );

        expect($result->parent?->public_id)->toBe($newParent->public_id);
        expect($subtask->fresh()->parent_task_id)->toBe($newParent->id);
        expect($subtask->fresh()->sort_order)->toBe(1);
    });

    it('logs a subtask_reparented activity row', function (): void {
        $fixture = taskFixture();
        $oldParent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $newParent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $oldParent->id,
        ]);
        test()->actingAs($fixture['user']);

        app(MoveSubtaskToParent::class)->handle(
            $subtask,
            MoveSubtaskToParentData::from(['parent_task_public_id' => $newParent->public_id]),
            $fixture['user'],
        );

        $log = $subtask->activityLogs()->where('event', 'subtask_reparented')->first();
        expect($log)->not->toBeNull();
        expect($log->user_id)->toBe($fixture['user']->id);
    });

    it('rejects reparenting a subtask to itself', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        expectValidationError(
            fn () => app(MoveSubtaskToParent::class)->handle(
                $subtask,
                MoveSubtaskToParentData::from(['parent_task_public_id' => $subtask->public_id]),
                $fixture['user'],
            ),
            'parent_task_public_id',
        );
    });

    it('rejects reparenting to a task that is itself a subtask', function (): void {
        $fixture = taskFixture();
        $root = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $otherSubtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $root->id,
        ]);
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $root->id,
        ]);

        expectValidationError(
            fn () => app(MoveSubtaskToParent::class)->handle(
                $subtask,
                MoveSubtaskToParentData::from(['parent_task_public_id' => $otherSubtask->public_id]),
                $fixture['user'],
            ),
            'task',
        );
    });

    it('rejects reparenting to a parent in a different container', function (): void {
        $fixture = taskFixture();
        $otherContainer = secondaryTaskContainerFixture($fixture['stack']);
        $oldParent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $newParent = Task::factory()->for($otherContainer['container'])->for($otherContainer['open'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $oldParent->id,
        ]);

        expectValidationError(
            fn () => app(MoveSubtaskToParent::class)->handle(
                $subtask,
                MoveSubtaskToParentData::from(['parent_task_public_id' => $newParent->public_id]),
                $fixture['user'],
            ),
            'parent_task_public_id',
        );
    });

    it('rejects reparenting a root task', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $root = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        expectValidationError(
            fn () => app(MoveSubtaskToParent::class)->handle(
                $root,
                MoveSubtaskToParentData::from(['parent_task_public_id' => $parent->public_id]),
                $fixture['user'],
            ),
            'task',
        );
    });

    it('rejects an invalid parent public id', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        expectValidationError(
            fn () => app(MoveSubtaskToParent::class)->handle(
                $subtask,
                MoveSubtaskToParentData::from(['parent_task_public_id' => '0000000000']),
                $fixture['user'],
            ),
            'parent_task_public_id',
        );
    });

    it('rejects reparenting to a parent the actor cannot view', function (): void {
        $fixture = taskFixture();
        $teamContainer = secondaryTaskContainerFixture($fixture['stack']);
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $teamContainer['container']->users()->attach($member->id);

        $oldParent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $hiddenParent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $oldParent->id,
        ]);
        TaskContainerPlacement::factory()->for($subtask)->for($teamContainer['container'])->for($teamContainer['open'], 'status')->create();

        expect(fn () => app(MoveSubtaskToParent::class)->handle(
            $subtask,
            MoveSubtaskToParentData::from(['parent_task_public_id' => $hiddenParent->public_id]),
            $member,
        ))->toThrow(AuthorizationException::class);
    });
});
