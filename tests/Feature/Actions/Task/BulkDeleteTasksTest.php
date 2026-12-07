<?php

use App\Actions\Task\BulkDeleteTasks;
use App\Actions\Task\Data\BulkDeleteTasksData;
use App\Enums\ContainerVisibility;
use App\Models\Task;
use App\Models\User;

describe('BulkDeleteTasks action', function (): void {
    it('deletes every selected task, with a selected subtask going along with its parent', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['parent_task_id' => $parent->id]);
        $other = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $kept = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $result = app(BulkDeleteTasks::class)->handle(BulkDeleteTasksData::from([
            'container_public_id' => $fixture['container']->public_id,
            'task_public_ids' => [$subtask->public_id, $parent->public_id, $other->public_id],
        ]), $fixture['user']);

        expect($result->changed)->toBe(3)
            ->and(Task::query()->whereKey([$parent->id, $subtask->id, $other->id])->exists())->toBeFalse()
            ->and(Task::query()->whereKey($kept->id)->exists())->toBeTrue();
    });

    it('deletes nothing when one task is in a container the person cannot see', function (): void {
        $fixture = taskFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($member);
        $hidden = secondaryTaskContainerFixture($fixture['stack']);
        $hidden['container']->update(['visibility' => ContainerVisibility::Invited]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $hiddenTask = Task::factory()->for($hidden['container'])->for($hidden['open'], 'status')->create();

        expectValidationError(fn () => app(BulkDeleteTasks::class)->handle(BulkDeleteTasksData::from([
            'container_public_id' => $fixture['container']->public_id,
            'task_public_ids' => [$task->public_id, $hiddenTask->public_id],
        ]), $member), 'task_public_ids');

        expect(Task::query()->whereKey([$task->id, $hiddenTask->id])->count())->toBe(2);
    });
});
