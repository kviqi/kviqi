<?php

use App\Actions\Task\Data\ReorderSubtaskData;
use App\Actions\Task\ReorderSubtask;
use App\Models\Task;

describe('ReorderSubtask action', function (): void {
    it('repositions a subtask among its siblings under the same parent', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $first = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
            'sort_order' => 0,
        ]);
        $second = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
            'sort_order' => 1,
        ]);
        $third = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
            'sort_order' => 2,
        ]);

        app(ReorderSubtask::class)->handle(
            $parent,
            $third,
            ReorderSubtaskData::from(['position' => 0]),
        );

        expect(Task::find($third->id)->sort_order)->toBe(0);
        expect(Task::find($first->id)->sort_order)->toBe(1);
        expect(Task::find($second->id)->sort_order)->toBe(2);
    });

    it('rejects reordering a subtask that does not belong to the given parent', function (): void {
        $fixture = taskFixture();
        $parentA = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $parentB = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parentA->id,
        ]);

        expectValidationError(
            fn () => app(ReorderSubtask::class)->handle(
                $parentB,
                $subtask,
                ReorderSubtaskData::from(['position' => 0]),
            ),
            'subtask',
        );
    });
});

/**
 * A parent with three subtasks at sort orders 0, 1 and 2.
 *
 * @return array{parent: Task, first: Task, second: Task, third: Task}
 */
function reorderSubtaskFamily(): array
{
    $fixture = taskFixture();
    $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
    [$first, $second, $third] = array_map(
        fn (int $sortOrder): Task => Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
            'sort_order' => $sortOrder,
        ]),
        [0, 1, 2],
    );

    return compact('parent', 'first', 'second', 'third');
}

/**
 * @param  list<Task>  $subtasks
 * @return list<int>
 */
function subtaskSortOrders(array $subtasks): array
{
    return array_map(fn (Task $subtask): int => $subtask->fresh()->sort_order, $subtasks);
}

describe('ReorderSubtask side effects on other rows', function (): void {
    it('leaves the updated_at of the siblings it renumbers alone', function (): void {
        $family = reorderSubtaskFamily();
        $stamps = [
            $family['first']->id => $family['first']->fresh()->updated_at->toDateTimeString(),
            $family['second']->id => $family['second']->fresh()->updated_at->toDateTimeString(),
        ];
        $this->travel(1)->day();

        app(ReorderSubtask::class)->handle($family['parent'], $family['third'], ReorderSubtaskData::from(['position' => 0]));

        expect(subtaskSortOrders([$family['third'], $family['first'], $family['second']]))->toBe([0, 1, 2]);
        expect($family['first']->fresh()->updated_at->toDateTimeString())->toBe($stamps[$family['first']->id]);
        expect($family['second']->fresh()->updated_at->toDateTimeString())->toBe($stamps[$family['second']->id]);
    });
});

describe('ReorderSubtask after_public_id placement', function (): void {
    it('places the subtask at the top when after_public_id is null', function (): void {
        $family = reorderSubtaskFamily();

        app(ReorderSubtask::class)->handle($family['parent'], $family['third'], ReorderSubtaskData::from(['position' => null, 'after_public_id' => null]));

        expect(subtaskSortOrders([$family['third'], $family['first'], $family['second']]))->toBe([0, 1, 2]);
    });

    it('places the subtask right after the sibling it names', function (): void {
        $family = reorderSubtaskFamily();

        app(ReorderSubtask::class)->handle($family['parent'], $family['third'], ReorderSubtaskData::from(['position' => null, 'after_public_id' => $family['first']->public_id]));

        expect(subtaskSortOrders([$family['first'], $family['third'], $family['second']]))->toBe([0, 1, 2]);
    });

    it('places the subtask at the end when after_public_id is not a sibling', function (): void {
        $family = reorderSubtaskFamily();

        app(ReorderSubtask::class)->handle($family['parent'], $family['first'], ReorderSubtaskData::from(['position' => null, 'after_public_id' => $family['parent']->public_id]));

        expect(subtaskSortOrders([$family['second'], $family['third'], $family['first']]))->toBe([0, 1, 2]);
    });

    it('ignores position when after_public_id is sent', function (): void {
        $family = reorderSubtaskFamily();

        app(ReorderSubtask::class)->handle($family['parent'], $family['third'], ReorderSubtaskData::from(['position' => 2, 'after_public_id' => null]));

        expect(subtaskSortOrders([$family['third'], $family['first'], $family['second']]))->toBe([0, 1, 2]);
    });

    it('requires position only when after_public_id is missing', function (): void {
        expectValidationError(fn () => ReorderSubtaskData::validate([]), 'position');

        expect(ReorderSubtaskData::validateAndCreate(['after_public_id' => null])->position)->toBeNull();
    });
});
