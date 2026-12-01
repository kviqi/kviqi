<?php

use App\Actions\Task\DeleteTask;
use App\Models\Container;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;

describe('DeleteTask action', function (): void {
    it('soft-deletes a task', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();
        $task = Task::factory()->for($container)->for($open, 'status')->create();
        $taskId = $task->id;

        app(DeleteTask::class)->handle($task);

        expect(Task::find($taskId))->toBeNull();
        expect(Task::withTrashed()->find($taskId))->not->toBeNull();
        expect(Task::withTrashed()->find($taskId)->deleted_at)->not->toBeNull();
    });

    it('logs a deleted activity row', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();
        $task = Task::factory()->for($container)->for($open, 'status')->create();
        $user = User::factory()->create(['stack_id' => $container->stack_id]);
        $this->actingAs($user);

        app(DeleteTask::class)->handle($task);

        $log = $task->activityLogs()->where('event', 'deleted')->first();
        expect($log)->not->toBeNull();
        expect($log->user_id)->toBe($user->id);
    });

    it('soft-deletes active secondary placements when deleting a task', function (): void {
        $mainSet = StatusSet::factory()->create();
        $mainOpen = Status::factory()->for($mainSet)->open()->create(['sort_order' => 0]);
        Status::factory()->for($mainSet)->done()->create(['sort_order' => 1]);
        $mainContainer = Container::factory()->for($mainSet)->create();

        $secondarySet = StatusSet::factory()->create();
        $secondaryOpen = Status::factory()->for($secondarySet)->open()->create(['sort_order' => 0]);
        Status::factory()->for($secondarySet)->done()->create(['sort_order' => 1]);
        $secondaryContainer = Container::factory()->for($secondarySet)->create();

        $task = Task::factory()->for($mainContainer)->for($mainOpen, 'status')->create();
        $placement = TaskContainerPlacement::factory()->for($task)->for($secondaryContainer)->for($secondaryOpen, 'status')->create();

        app(DeleteTask::class)->handle($task);

        expect(TaskContainerPlacement::find($placement->id))->toBeNull();
        expect(TaskContainerPlacement::withTrashed()->find($placement->id)->deleted_at)->not->toBeNull();
    });

    it('soft-deletes all subtasks when deleting a parent task', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtaskA = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);
        $subtaskB = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        app(DeleteTask::class)->handle($parent);

        expect(Task::find($parent->id))->toBeNull();
        expect(Task::find($subtaskA->id))->toBeNull();
        expect(Task::find($subtaskB->id))->toBeNull();
        expect(Task::withTrashed()->find($subtaskA->id)->deleted_at)->not->toBeNull();
        expect(Task::withTrashed()->find($subtaskB->id)->deleted_at)->not->toBeNull();
    });
});

describe('Deleting a task over HTTP', function (): void {
    it('deletes the task and goes back to the page it came from', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $from = route('containers.show', $fixture['container']);

        $this->actingAs($fixture['user'])
            ->from($from)
            ->delete(route('tasks.destroy', $task))
            ->assertRedirect($from);

        expect(Task::find($task->id))->toBeNull();
    });

    it('goes to the container when deleted from the task page', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        $this->actingAs($fixture['user'])
            ->from(route('tasks.show', $task))
            ->delete(route('tasks.destroy', $task))
            ->assertRedirect(route('containers.show', $fixture['container']));

        expect(Task::find($task->id))->toBeNull();
    });

    it('does not let someone outside the container delete the task', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $outsider = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        $this->actingAs($outsider)
            ->delete(route('tasks.destroy', $task))
            ->assertNotFound();

        expect(Task::find($task->id))->not->toBeNull();
    });
});
