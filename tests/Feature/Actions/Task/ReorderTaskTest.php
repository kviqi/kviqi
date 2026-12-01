<?php

use App\Actions\Task\Data\ReorderTaskData;
use App\Actions\Task\ReorderTask;
use App\Models\Container;
use App\Models\Stack;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Optional;

describe('ReorderTask action', function (): void {
    it('repositions a task within the same status group', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();

        $task0 = Task::factory()->for($container)->for($open, 'status')->create(['sort_order' => 0]);
        $task1 = Task::factory()->for($container)->for($open, 'status')->create(['sort_order' => 1]);
        $task2 = Task::factory()->for($container)->for($open, 'status')->create(['sort_order' => 2]);

        // Move task2 (position 2) to position 0
        $data = ReorderTaskData::from(['position' => 0, 'status_key' => null]);

        app(ReorderTask::class)->handle($task2, $data);

        expect(Task::find($task2->id)->sort_order)->toBe(0);
        // task0 and task1 should shift up
        expect(Task::find($task0->id)->sort_order)->toBe(1);
        expect(Task::find($task1->id)->sort_order)->toBe(2);
    });

    it('atomically moves task to another status group at given position', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        $done = Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();

        // Three tasks in done group
        $doneTask0 = Task::factory()->for($container)->for($done, 'status')->create(['sort_order' => 0]);
        $doneTask1 = Task::factory()->for($container)->for($done, 'status')->create(['sort_order' => 1]);
        $doneTask2 = Task::factory()->for($container)->for($done, 'status')->create(['sort_order' => 2]);

        $task = Task::factory()->for($container)->for($open, 'status')->create(['sort_order' => 0]);

        // Move task to done group at position 1
        $data = ReorderTaskData::from(['position' => 1, 'status_key' => $done->key]);

        app(ReorderTask::class)->handle($task, $data);

        $fresh = Task::find($task->id);
        expect($fresh->status_id)->toBe($done->id);
        expect($fresh->sort_order)->toBe(1);

        // doneTask0 stays at 0, doneTask1 and doneTask2 shift
        expect(Task::find($doneTask0->id)->sort_order)->toBe(0);
        expect(Task::find($doneTask1->id)->sort_order)->toBe(2);
        expect(Task::find($doneTask2->id)->sort_order)->toBe(3);
    });

    it('throws ValidationException when target status does not belong to container set', function (): void {
        $setA = StatusSet::factory()->create();
        $openA = Status::factory()->for($setA)->open()->create(['sort_order' => 0]);
        Status::factory()->for($setA)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($setA)->create();
        $task = Task::factory()->for($container)->for($openA, 'status')->create(['sort_order' => 0]);

        $setB = StatusSet::factory()->create();
        $foreignStatus = Status::factory()->for($setB)->open()->create(['sort_order' => 0]);
        Status::factory()->for($setB)->done()->create(['sort_order' => 1]);

        $data = ReorderTaskData::from(['position' => 0, 'status_key' => $foreignStatus->key]);

        expect(fn () => app(ReorderTask::class)->handle($task, $data))
            ->toThrow(ValidationException::class);
    });

    it('logs a status_changed when reordering across status groups', function (): void {
        $fixture = taskFixture();
        $done = Status::factory()->for($fixture['set'])->done()->create(['sort_order' => 3, 'name' => 'Done '.uniqid()]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['sort_order' => 0]);
        $this->actingAs($fixture['user']);

        $data = ReorderTaskData::from(['position' => 0, 'status_key' => $done->key]);

        app(ReorderTask::class)->handle($task, $data);

        $log = $task->activityLogs()->where('event', 'status_changed')->latest('id')->first();
        expect($log)->not->toBeNull();
        expect($log->from_status_id)->toBe($fixture['open']->id);
        expect($log->to_status_id)->toBe($done->id);
        expect($log->to_status_name)->toBe($done->name);
        expect($log->to_status_type)->toBe('done');
    });

    it('does not log status_changed when reordering within same status group', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();

        $task0 = Task::factory()->for($container)->for($open, 'status')->create(['sort_order' => 0]);
        $task1 = Task::factory()->for($container)->for($open, 'status')->create(['sort_order' => 1]);

        $countBefore = $task0->activityLogs()->where('event', 'status_changed')->count();

        $data = ReorderTaskData::from(['position' => 1, 'status_key' => null]);

        app(ReorderTask::class)->handle($task0, $data);

        $countAfter = $task0->activityLogs()->where('event', 'status_changed')->count();
        expect($countAfter)->toBe($countBefore);
    });
});

describe('ReorderTask side effects on other rows', function (): void {
    it('leaves the updated_at of the siblings it renumbers alone', function (): void {
        $fixture = taskFixture();
        $first = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['sort_order' => 0]);
        $second = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['sort_order' => 1]);
        $moved = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['sort_order' => 2]);
        $doneSibling = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create(['sort_order' => 0]);
        $stamps = collect([$first, $second, $doneSibling])->mapWithKeys(fn (Task $task): array => [$task->id => $task->fresh()->updated_at->toDateTimeString()]);
        $this->travel(1)->day();

        app(ReorderTask::class)->handle($moved, ReorderTaskData::from(['position' => 0, 'status_key' => null]));
        app(ReorderTask::class)->handle($first, ReorderTaskData::from(['position' => 0, 'status_key' => $fixture['done']->key]));

        expect($second->fresh()->sort_order)->toBe(2);
        expect($doneSibling->fresh()->sort_order)->toBe(1);
        expect($second->fresh()->updated_at->toDateTimeString())->toBe($stamps[$second->id]);
        expect($doneSibling->fresh()->updated_at->toDateTimeString())->toBe($stamps[$doneSibling->id]);
    });

    it('changes only the status of a subtask dropped on the board and keeps its order under the parent', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['sort_order' => 0]);
        $rootInDone = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create(['sort_order' => 0]);
        $firstSubtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['parent_task_id' => $parent->id, 'sort_order' => 0]);
        $secondSubtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['parent_task_id' => $parent->id, 'sort_order' => 1]);

        app(ReorderTask::class)->handle($secondSubtask, ReorderTaskData::from(['position' => 0, 'status_key' => $fixture['done']->key]));

        expect($secondSubtask->fresh()->status_id)->toBe($fixture['done']->id);
        expect($secondSubtask->fresh()->sort_order)->toBe(1);
        expect($firstSubtask->fresh()->sort_order)->toBe(0);
        expect($rootInDone->fresh()->sort_order)->toBe(0);
    });
});

/**
 * Three root tasks in the open column at sort orders 0, 2 and 4, and a task from another
 * container placed on the same board at sort order 3.
 *
 * @return array<string, mixed>
 */
function reorderMixedMainBoard(): array
{
    $stack = Stack::factory()->create();
    $board = secondaryTaskContainerFixture($stack);
    $home = secondaryTaskContainerFixture($stack);
    $first = Task::factory()->for($board['container'])->for($board['open'], 'status')->create(['sort_order' => 0]);
    $second = Task::factory()->for($board['container'])->for($board['open'], 'status')->create(['sort_order' => 2]);
    $third = Task::factory()->for($board['container'])->for($board['open'], 'status')->create(['sort_order' => 4]);
    $placed = Task::factory()->for($home['container'])->for($home['open'], 'status')->create();
    TaskContainerPlacement::factory()->for($placed)->for($board['container'])->for($board['open'], 'status')->create(['sort_order' => 3]);

    return compact('board', 'home', 'first', 'second', 'third', 'placed');
}

/**
 * @param  list<Task>  $tasks
 * @return list<int>
 */
function reorderedSortOrders(array $tasks): array
{
    return array_map(fn (Task $task): int => $task->fresh()->sort_order, $tasks);
}

/**
 * @param  array<string, mixed>  $board
 */
function reorderedPlacementSortOrder(array $board): int
{
    return TaskContainerPlacement::query()
        ->where('task_id', $board['placed']->id)
        ->where('container_id', $board['board']['container']->id)
        ->value('sort_order');
}

describe('ReorderTask after_public_id placement', function (): void {
    it('places the task at the top when after_public_id is null', function (): void {
        $board = reorderMixedMainBoard();

        app(ReorderTask::class)->handle($board['third'], ReorderTaskData::from(['position' => null, 'status_key' => null, 'after_public_id' => null]));

        expect(reorderedSortOrders([$board['third'], $board['first'], $board['second']]))->toBe([0, 1, 2]);
    });

    it('places the task right after the sibling it names', function (): void {
        $board = reorderMixedMainBoard();

        app(ReorderTask::class)->handle($board['third'], ReorderTaskData::from(['position' => null, 'status_key' => null, 'after_public_id' => $board['first']->public_id]));

        expect(reorderedSortOrders([$board['first'], $board['third'], $board['second']]))->toBe([0, 1, 2]);
    });

    it('renumbers main tasks and placements as one column when the task lands after a placement', function (): void {
        $board = reorderMixedMainBoard();

        app(ReorderTask::class)->handle($board['first'], ReorderTaskData::from(['position' => null, 'status_key' => null, 'after_public_id' => $board['placed']->public_id]));

        expect(reorderedSortOrders([$board['second'], $board['first'], $board['third']]))->toBe([0, 2, 3]);
        expect(reorderedPlacementSortOrder($board))->toBe(1);
    });

    it('places the task after the parent of a subtask row it names', function (): void {
        $board = reorderMixedMainBoard();
        $subtaskOfFirst = Task::factory()->for($board['board']['container'])->for($board['board']['open'], 'status')->create(['parent_task_id' => $board['first']->id, 'sort_order' => 0]);

        app(ReorderTask::class)->handle($board['third'], ReorderTaskData::from(['position' => null, 'status_key' => null, 'after_public_id' => $subtaskOfFirst->public_id]));

        expect(reorderedSortOrders([$board['first'], $board['third'], $board['second']]))->toBe([0, 1, 2]);
        expect($subtaskOfFirst->fresh()->sort_order)->toBe(0);
    });

    it('places the task at the end when after_public_id is not on the board', function (): void {
        $board = reorderMixedMainBoard();
        $elsewhere = Task::factory()->create();

        app(ReorderTask::class)->handle($board['first'], ReorderTaskData::from(['position' => null, 'status_key' => null, 'after_public_id' => $elsewhere->public_id]));
        expect(reorderedSortOrders([$board['second'], $board['third'], $board['first']]))->toBe([0, 2, 3]);

        app(ReorderTask::class)->handle($board['second'], ReorderTaskData::from(['position' => null, 'status_key' => null, 'after_public_id' => 'no-such-task']));
        expect(reorderedSortOrders([$board['third'], $board['first'], $board['second']]))->toBe([1, 2, 3]);
        expect(reorderedPlacementSortOrder($board))->toBe(0);
    });

    it('ignores position when after_public_id is sent', function (): void {
        $board = reorderMixedMainBoard();

        app(ReorderTask::class)->handle($board['first'], ReorderTaskData::from(['position' => 0, 'status_key' => null, 'after_public_id' => $board['third']->public_id]));

        expect(reorderedSortOrders([$board['second'], $board['third'], $board['first']]))->toBe([0, 2, 3]);
    });

    it('places the task after the named row in another status column', function (): void {
        $fixture = taskFixture();
        $doneFirst = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create(['sort_order' => 0]);
        $doneSecond = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create(['sort_order' => 1]);
        $moved = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['sort_order' => 0]);

        app(ReorderTask::class)->handle($moved, ReorderTaskData::from(['position' => null, 'status_key' => $fixture['done']->key, 'after_public_id' => $doneFirst->public_id]));

        expect($moved->fresh()->status_id)->toBe($fixture['done']->id);
        expect(reorderedSortOrders([$doneFirst, $moved, $doneSecond]))->toBe([0, 1, 2]);
    });

    it('requires position only when after_public_id is missing', function (): void {
        expectValidationError(fn () => ReorderTaskData::validate(['status_key' => null]), 'position');

        expect(ReorderTaskData::validateAndCreate(['after_public_id' => null])->position)->toBeNull();
        expect(ReorderTaskData::validateAndCreate(['position' => 2])->after_public_id)->toBeInstanceOf(Optional::class);
    });
});
