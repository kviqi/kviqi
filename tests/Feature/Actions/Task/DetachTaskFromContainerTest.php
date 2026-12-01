<?php

use App\Actions\Task\DetachTaskFromContainer;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;

describe('DetachTaskFromContainer action', function (): void {
    it('soft-deletes the placement and writes an activity log', function (): void {
        $main = secondaryTaskContainerFixture();
        $secondary = secondaryTaskContainerFixture();
        $task = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $placement = TaskContainerPlacement::factory()->for($task)->for($secondary['container'])->for($secondary['open'], 'status')->create();
        $actor = User::factory()->create();

        app(DetachTaskFromContainer::class)->handle($task, $secondary['container'], $actor);

        expect(TaskContainerPlacement::find($placement->id))->toBeNull();
        expect(TaskContainerPlacement::withTrashed()->find($placement->id)->deleted_at)->not->toBeNull();

        $log = $task->activityLogs()->where('event', 'secondary_container_detached')->first();
        expect($log->user_id)->toBe($actor->id);
        expect($log->from_container_id)->toBe($secondary['container']->id);
    });
});
