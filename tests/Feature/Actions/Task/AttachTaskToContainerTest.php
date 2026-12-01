<?php

use App\Actions\Task\AttachTaskToContainer;
use App\Actions\Task\Data\AttachTaskToContainerData;
use App\Actions\Task\ListContainerTasks;
use App\Models\Stack;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskContainerPlacement;

describe('AttachTaskToContainer action', function (): void {
    it('attaches a task with the first open status by default', function (): void {
        $stack = Stack::factory()->create();
        $main = secondaryTaskContainerFixture($stack);
        $secondary = secondaryTaskContainerFixture($stack);
        Status::factory()->for($secondary['set'])->open()->create(['sort_order' => 2]);
        $task = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $actor = taskActorForStack($stack);

        $result = app(AttachTaskToContainer::class)->handle(
            $task,
            AttachTaskToContainerData::from(['container_public_id' => $secondary['container']->public_id, 'status_key' => null]),
            $actor,
        );

        $placement = TaskContainerPlacement::where('task_id', $task->id)->where('container_id', $secondary['container']->id)->first();

        expect($placement)->not->toBeNull();
        expect($placement->status_id)->toBe($secondary['open']->id);
        expect($result->secondary_placements->first()->status->key)->toBe($secondary['open']->key);

        $log = $task->activityLogs()->where('event', 'secondary_container_attached')->first();
        expect($log->user_id)->toBe($actor->id);
        expect($log->to_container_id)->toBe($secondary['container']->id);
    });

    it('rejects duplicate and main-container placements', function (): void {
        $stack = Stack::factory()->create();
        $main = secondaryTaskContainerFixture($stack);
        $secondary = secondaryTaskContainerFixture($stack);
        $task = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $actor = taskActorForStack($stack);
        $data = AttachTaskToContainerData::from(['container_public_id' => $secondary['container']->public_id, 'status_key' => null]);

        app(AttachTaskToContainer::class)->handle($task, $data, $actor);

        expectValidationError(
            fn () => app(AttachTaskToContainer::class)->handle($task, $data, $actor),
            'container_public_id',
        );

        expectValidationError(
            fn () => app(AttachTaskToContainer::class)->handle(
                $task,
                AttachTaskToContainerData::from(['container_public_id' => $main['container']->public_id, 'status_key' => null]),
                $actor,
            ),
            'container_public_id',
        );
    });

    it('rejects a status from another container', function (): void {
        $stack = Stack::factory()->create();
        $main = secondaryTaskContainerFixture($stack);
        $secondary = secondaryTaskContainerFixture($stack);
        $foreign = secondaryTaskContainerFixture($stack);
        $task = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $actor = taskActorForStack($stack);

        expectValidationError(
            fn () => app(AttachTaskToContainer::class)->handle(
                $task,
                AttachTaskToContainerData::from(['container_public_id' => $secondary['container']->public_id, 'status_key' => $foreign['open']->key]),
                $actor,
            ),
            'status_key',
        );
    });

    it('rejects when the actor is not a member of the target container', function (): void {
        $fixture = stackFixture();
        $main = secondaryTaskContainerFixture($fixture['stack']);
        $secondary = secondaryTaskContainerFixture($fixture['stack']);
        $task = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();

        expectValidationError(
            fn () => app(AttachTaskToContainer::class)->handle(
                $task,
                AttachTaskToContainerData::from(['container_public_id' => $secondary['container']->public_id, 'status_key' => null]),
                $fixture['member'],
            ),
            'container_public_id',
        );
    });

    it('restores a soft-deleted placement when re-attaching', function (): void {
        $stack = Stack::factory()->create();
        $main = secondaryTaskContainerFixture($stack);
        $secondary = secondaryTaskContainerFixture($stack);
        $task = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $placement = TaskContainerPlacement::factory()->for($task)->for($secondary['container'])->for($secondary['open'], 'status')->create();
        $placement->delete();

        app(AttachTaskToContainer::class)->handle(
            $task,
            AttachTaskToContainerData::from(['container_public_id' => $secondary['container']->public_id, 'status_key' => $secondary['done']->key]),
            taskActorForStack($stack),
        );

        $restored = TaskContainerPlacement::withTrashed()->find($placement->id);

        expect($restored->deleted_at)->toBeNull();
        expect($restored->status_id)->toBe($secondary['done']->id);
        expect(TaskContainerPlacement::where('task_id', $task->id)->where('container_id', $secondary['container']->id)->count())->toBe(1);
    });

    it('attaches a subtask to a secondary container and exposes parent metadata on the board list', function (): void {
        $stack = Stack::factory()->create();
        $main = secondaryTaskContainerFixture($stack);
        $team = secondaryTaskContainerFixture($stack);
        Task::factory()->for($team['container'])->for($team['open'], 'status')->create();
        $parent = Task::factory()->for($main['container'])->for($main['open'], 'status')->create(['title' => 'Campaign parent']);
        $subtask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);
        $actor = taskActorForStack($stack);

        app(AttachTaskToContainer::class)->handle(
            $subtask,
            AttachTaskToContainerData::from(['container_public_id' => $team['container']->public_id, 'status_key' => $team['done']->key]),
            $actor,
        );

        $rowsById = collect(app(ListContainerTasks::class)->handle($team['container'], boardViewer(), includeDone: true)->all())->keyBy('public_id');
        $row = $rowsById->get($subtask->public_id);

        expect($row->is_subtask)->toBeTrue();
        expect($row->is_main_container)->toBeFalse();
        expect($row->parent?->public_id)->toBe($parent->public_id);
        expect($row->viewed_status->key)->toBe($team['done']->key);
        expect($rowsById->has($parent->public_id))->toBeFalse();
    });
});
