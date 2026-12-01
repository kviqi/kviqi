<?php

use App\Actions\Task\ChangeTaskStatus;
use App\Actions\Task\Data\ChangeTaskStatusData;
use App\Models\Container;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use Illuminate\Validation\ValidationException;

describe('ChangeTaskStatus action', function (): void {
    it('changes the task status and returns TaskData', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        $done = Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();
        $task = Task::factory()->for($container)->for($open, 'status')->create();

        $data = ChangeTaskStatusData::from(['status_key' => $done->key]);

        $result = app(ChangeTaskStatus::class)->handle($task, $data);

        expect($result->status->key)->toBe($done->key);
        expect(Task::find($task->id)->status_id)->toBe($done->id);
    });

    it('throws ValidationException when status does not belong to container set', function (): void {
        $setA = StatusSet::factory()->create();
        $openA = Status::factory()->for($setA)->open()->create(['sort_order' => 0]);
        Status::factory()->for($setA)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($setA)->create();
        $task = Task::factory()->for($container)->for($openA, 'status')->create();

        $setB = StatusSet::factory()->create();
        $foreignStatus = Status::factory()->for($setB)->open()->create(['sort_order' => 0]);
        Status::factory()->for($setB)->done()->create(['sort_order' => 1]);

        $data = ChangeTaskStatusData::from(['status_key' => $foreignStatus->key]);

        expect(fn () => app(ChangeTaskStatus::class)->handle($task, $data))
            ->toThrow(ValidationException::class);
    });

    it('appends to end of target (container, status) group', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        $done = Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();

        // Two tasks already at done
        Task::factory()->for($container)->for($done, 'status')->create(['sort_order' => 0]);
        Task::factory()->for($container)->for($done, 'status')->create(['sort_order' => 1]);

        $task = Task::factory()->for($container)->for($open, 'status')->create(['sort_order' => 0]);

        $data = ChangeTaskStatusData::from(['status_key' => $done->key]);

        $result = app(ChangeTaskStatus::class)->handle($task, $data);

        expect($result->sort_order)->toBe(2);
    });

    it('logs a status_changed activity row with from/to snapshots', function (): void {
        $fixture = taskFixture();
        $open = Status::factory()->for($fixture['set'])->open()->create(['sort_order' => 2, 'name' => 'Open '.uniqid()]);
        $done = Status::factory()->for($fixture['set'])->done()->create(['sort_order' => 3, 'name' => 'Done '.uniqid()]);
        $task = Task::factory()->for($fixture['container'])->for($open, 'status')->create();
        $this->actingAs($fixture['user']);

        $data = ChangeTaskStatusData::from(['status_key' => $done->key]);

        app(ChangeTaskStatus::class)->handle($task, $data);

        $log = $task->activityLogs()->where('event', 'status_changed')->first();
        expect($log)->not->toBeNull();
        expect($log->user_id)->toBe($fixture['user']->id);
        expect($log->from_status_id)->toBe($open->id);
        expect($log->from_status_name)->toBe($open->name);
        expect($log->from_status_type)->toBe('open');
        expect($log->to_status_id)->toBe($done->id);
        expect($log->to_status_name)->toBe($done->name);
        expect($log->to_status_type)->toBe('done');
    });

    it('does not change secondary placement statuses when the main task status changes', function (): void {
        $mainSet = StatusSet::factory()->create();
        $mainOpen = Status::factory()->for($mainSet)->open()->create(['sort_order' => 0]);
        $mainDone = Status::factory()->for($mainSet)->done()->create(['sort_order' => 1]);
        $mainContainer = Container::factory()->for($mainSet)->create();

        $secondarySet = StatusSet::factory()->create();
        $secondaryOpen = Status::factory()->for($secondarySet)->open()->create(['sort_order' => 0]);
        Status::factory()->for($secondarySet)->done()->create(['sort_order' => 1]);
        $secondaryContainer = Container::factory()->for($secondarySet)->create();

        $task = Task::factory()->for($mainContainer)->for($mainOpen, 'status')->create();
        $placement = TaskContainerPlacement::factory()->for($task)->for($secondaryContainer)->for($secondaryOpen, 'status')->create();

        app(ChangeTaskStatus::class)->handle($task, ChangeTaskStatusData::from(['status_key' => $mainDone->key]));

        expect($task->fresh()->status_id)->toBe($mainDone->id);
        expect($placement->fresh()->status_id)->toBe($secondaryOpen->id);
    });

    it('does not change subtask statuses when the parent status changes without sync_subtasks', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        app(ChangeTaskStatus::class)->handle(
            $parent,
            ChangeTaskStatusData::from(['status_key' => $fixture['done']->key]),
            $fixture['user'],
        );

        expect($parent->fresh()->status_id)->toBe($fixture['done']->id);
        expect($subtask->fresh()->status_id)->toBe($fixture['open']->id);
    });

    it('syncs direct subtasks when sync_subtasks is true', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtaskA = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);
        $subtaskB = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);
        test()->actingAs($fixture['user']);

        app(ChangeTaskStatus::class)->handle(
            $parent,
            ChangeTaskStatusData::from(['status_key' => $fixture['done']->key, 'sync_subtasks' => true]),
            $fixture['user'],
        );

        expect($subtaskA->fresh()->status_id)->toBe($fixture['done']->id);
        expect($subtaskB->fresh()->status_id)->toBe($fixture['done']->id);
        expect($parent->activityLogs()->where('event', 'subtasks_status_synced')->exists())->toBeTrue();
    });

    it('leaves already-matching subtasks unchanged when sync_subtasks is true', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $matching = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create([
            'parent_task_id' => $parent->id,
            'sort_order' => 5,
        ]);

        app(ChangeTaskStatus::class)->handle(
            $parent,
            ChangeTaskStatusData::from(['status_key' => $fixture['done']->key, 'sync_subtasks' => true]),
            $fixture['user'],
        );

        expect($matching->fresh()->status_id)->toBe($fixture['done']->id);
        expect($matching->fresh()->sort_order)->toBe(5);
    });
});

describe('ChangeTaskStatus subtask order', function (): void {
    it('keeps a subtask in its place under the parent when its status changes', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create(['sort_order' => 7]);
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
            'sort_order' => 1,
        ]);

        app(ChangeTaskStatus::class)->handle($subtask, ChangeTaskStatusData::from(['status_key' => $fixture['done']->key]));

        expect($subtask->fresh()->status_id)->toBe($fixture['done']->id);
        expect($subtask->fresh()->sort_order)->toBe(1);
    });

    it('keeps the subtasks in their order when a parent syncs its status to them', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create(['sort_order' => 7]);
        $first = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['parent_task_id' => $parent->id, 'sort_order' => 0]);
        $second = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['parent_task_id' => $parent->id, 'sort_order' => 1]);

        app(ChangeTaskStatus::class)->handle(
            $parent,
            ChangeTaskStatusData::from(['status_key' => $fixture['done']->key, 'sync_subtasks' => true]),
            $fixture['user'],
        );

        expect($first->fresh()->status_id)->toBe($fixture['done']->id);
        expect([$first->fresh()->sort_order, $second->fresh()->sort_order])->toBe([0, 1]);
    });

    it('appends a root task after the root tasks of the column, not after subtasks there', function (): void {
        $fixture = taskFixture();
        $doneParent = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create(['sort_order' => 0]);
        Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create(['parent_task_id' => $doneParent->id, 'sort_order' => 40]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['sort_order' => 0]);

        $result = app(ChangeTaskStatus::class)->handle($task, ChangeTaskStatusData::from(['status_key' => $fixture['done']->key]));

        expect($result->sort_order)->toBe(1);
    });
});
