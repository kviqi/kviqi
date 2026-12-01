<?php

use App\Actions\Task\AttachTaskToContainer;
use App\Actions\Task\ChangeTaskSecondaryStatus;
use App\Actions\Task\Data\AttachTaskToContainerData;
use App\Actions\Task\Data\ChangeTaskSecondaryStatusData;
use App\Models\Stack;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;

describe('ChangeTaskSecondaryStatus action', function (): void {
    it('keeps main status independent and logs secondary status changes', function (): void {
        $stack = Stack::factory()->create();
        $main = secondaryTaskContainerFixture($stack);
        $secondary = secondaryTaskContainerFixture($stack);
        $foreign = secondaryTaskContainerFixture($stack);
        $task = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $actor = taskActorForStack($stack);

        app(AttachTaskToContainer::class)->handle(
            $task,
            AttachTaskToContainerData::from([
                'container_public_id' => $secondary['container']->public_id,
                'status_key' => $secondary['open']->key,
            ]),
            $actor,
        );

        expectValidationError(
            fn () => app(ChangeTaskSecondaryStatus::class)->handle(
                $task,
                $secondary['container'],
                ChangeTaskSecondaryStatusData::from(['status_key' => $foreign['done']->key]),
                $actor,
            ),
            'status_key',
        );

        $result = app(ChangeTaskSecondaryStatus::class)->handle(
            $task,
            $secondary['container'],
            ChangeTaskSecondaryStatusData::from(['status_key' => $secondary['done']->key]),
            $actor,
        );

        expect($task->fresh()->status_id)->toBe($main['open']->id);
        expect($result->main_status->key)->toBe($main['open']->key);
        expect($result->secondary_placements->first()->status->key)->toBe($secondary['done']->key);

        $log = $task->activityLogs()->where('event', 'secondary_status_changed')->first();
        expect($log->from_status_id)->toBe($secondary['open']->id);
        expect($log->to_status_id)->toBe($secondary['done']->id);
    });

    it('appends status changes to the target group', function (): void {
        $main = secondaryTaskContainerFixture();
        $secondary = secondaryTaskContainerFixture();
        $firstTask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $movedTask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();

        TaskContainerPlacement::factory()->for($firstTask)->for($secondary['container'])->for($secondary['done'], 'status')->create(['sort_order' => 0]);
        TaskContainerPlacement::factory()->for($movedTask)->for($secondary['container'])->for($secondary['open'], 'status')->create(['sort_order' => 0]);

        app(ChangeTaskSecondaryStatus::class)->handle(
            $movedTask,
            $secondary['container'],
            ChangeTaskSecondaryStatusData::from(['status_key' => $secondary['done']->key]),
            User::factory()->create(),
        );

        $placement = TaskContainerPlacement::where('task_id', $movedTask->id)->where('container_id', $secondary['container']->id)->first();
        expect($placement->sort_order)->toBe(1);
    });
});
