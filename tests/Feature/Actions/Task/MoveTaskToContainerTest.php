<?php

use App\Actions\Container\Helpers\EnsureContainerNotDoneTaskLimit;
use App\Actions\Task\Data\MoveTaskToContainerData;
use App\Actions\Task\MoveTaskToContainer;
use App\Enums\StatusType;
use App\Models\Stack;
use App\Models\Task;
use App\Models\TaskContainerPlacement;

describe('MoveTaskToContainer action', function (): void {
    it('moves a root task to an accessible container and remaps status by type', function (): void {
        $stack = Stack::factory()->create();
        $user = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $task = Task::factory()->for($source['container'])->for($source['done'], 'status')->create();

        $result = app(MoveTaskToContainer::class)->handle(
            $task,
            MoveTaskToContainerData::from(['container_public_id' => $target['container']->public_id]),
            $user,
        );

        expect($result->main_container->public_id)->toBe($target['container']->public_id);
        expect($result->status->key)->toBe($target['done']->key);
        expect($result->status->type)->toBe(StatusType::Done);
    });

    it('returns the current task unchanged when the target container matches the main container', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['sort_order' => 4]);

        $result = app(MoveTaskToContainer::class)->handle(
            $task,
            MoveTaskToContainerData::from(['container_public_id' => $fixture['container']->public_id]),
            $fixture['user'],
        );

        expect($result->main_container->public_id)->toBe($fixture['container']->public_id);
        expect($result->sort_order)->toBe(4);
    });

    it('cascades container moves to all direct subtasks when moving a root parent', function (): void {
        $stack = Stack::factory()->create();
        $user = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $parent = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        $subtask = Task::factory()->for($source['container'])->for($source['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        app(MoveTaskToContainer::class)->handle(
            $parent,
            MoveTaskToContainerData::from(['container_public_id' => $target['container']->public_id]),
            $user,
        );

        expect($parent->fresh()->container_id)->toBe($target['container']->id);
        expect($subtask->fresh()->container_id)->toBe($target['container']->id);
        expect($subtask->fresh()->status_id)->toBe($target['open']->id);
    });

    it('rejects moving a subtask main container independently of its parent', function (): void {
        $stack = Stack::factory()->create();
        $user = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $parent = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        $subtask = Task::factory()->for($source['container'])->for($source['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        expectValidationError(
            fn () => app(MoveTaskToContainer::class)->handle(
                $subtask,
                MoveTaskToContainerData::from(['container_public_id' => $target['container']->public_id]),
                $user,
            ),
            'container_public_id',
        );

        expect($subtask->fresh()->container_id)->toBe($source['container']->id);
        expect($parent->fresh()->container_id)->toBe($source['container']->id);
    });

    it('rejects moving to a container outside the actor stack', function (): void {
        $fixture = taskFixture();
        $foreign = secondaryTaskContainerFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        expectValidationError(
            fn () => app(MoveTaskToContainer::class)->handle(
                $task,
                MoveTaskToContainerData::from(['container_public_id' => $foreign['container']->public_id]),
                $fixture['user'],
            ),
            'container_public_id',
        );
    });
});

describe('MoveTaskToContainer placements and limits', function (): void {
    it('drops the secondary placements the task and its subtasks had in the target', function (): void {
        $stack = Stack::factory()->create();
        $user = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $parent = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        $first = Task::factory()->for($source['container'])->for($source['open'], 'status')->create(['parent_task_id' => $parent->id, 'sort_order' => 0]);
        $second = Task::factory()->for($source['container'])->for($source['done'], 'status')->create(['parent_task_id' => $parent->id, 'sort_order' => 1]);
        TaskContainerPlacement::factory()->for($parent)->for($target['container'])->for($target['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($second)->for($target['container'])->for($target['open'], 'status')->create();

        app(MoveTaskToContainer::class)->handle(
            $parent,
            MoveTaskToContainerData::from(['container_public_id' => $target['container']->public_id]),
            $user,
        );

        expect(TaskContainerPlacement::where('container_id', $target['container']->id)->exists())->toBeFalse();
        expect($second->fresh()->container_id)->toBe($target['container']->id);
        expect([$first->fresh()->sort_order, $second->fresh()->sort_order])->toBe([0, 1]);
    });

    it('refuses to move an active task into a container that has the maximum of active tasks', function (): void {
        $stack = Stack::factory()->create();
        $user = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        Task::factory()->count(EnsureContainerNotDoneTaskLimit::MAX_NOT_DONE_TASKS)->for($target['container'])->for($target['open'], 'status')->create();
        $task = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();

        expectValidationError(
            fn () => app(MoveTaskToContainer::class)->handle(
                $task,
                MoveTaskToContainerData::from(['container_public_id' => $target['container']->public_id]),
                $user,
            ),
            'container_public_id',
        );

        expect($task->fresh()->container_id)->toBe($source['container']->id);
    });

    it('still moves a done task into a container that has the maximum of active tasks', function (): void {
        $stack = Stack::factory()->create();
        $user = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        Task::factory()->count(EnsureContainerNotDoneTaskLimit::MAX_NOT_DONE_TASKS)->for($target['container'])->for($target['open'], 'status')->create();
        $task = Task::factory()->for($source['container'])->for($source['done'], 'status')->create();

        app(MoveTaskToContainer::class)->handle(
            $task,
            MoveTaskToContainerData::from(['container_public_id' => $target['container']->public_id]),
            $user,
        );

        expect($task->fresh()->container_id)->toBe($target['container']->id);
    });
});
