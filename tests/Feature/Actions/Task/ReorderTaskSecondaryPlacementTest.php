<?php

use App\Actions\Task\Data\ReorderTaskSecondaryPlacementData;
use App\Actions\Task\ReorderTaskSecondaryPlacement;
use App\Models\Stack;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;

describe('ReorderTaskSecondaryPlacement action', function (): void {
    it('reorders with an atomic status and position change', function (): void {
        $main = secondaryTaskContainerFixture();
        $secondary = secondaryTaskContainerFixture();
        $actor = User::factory()->create();
        $firstTask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $secondTask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $movedTask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();

        TaskContainerPlacement::factory()->for($firstTask)->for($secondary['container'])->for($secondary['done'], 'status')->create(['sort_order' => 0]);
        TaskContainerPlacement::factory()->for($secondTask)->for($secondary['container'])->for($secondary['done'], 'status')->create(['sort_order' => 1]);
        TaskContainerPlacement::factory()->for($movedTask)->for($secondary['container'])->for($secondary['open'], 'status')->create(['sort_order' => 0]);

        app(ReorderTaskSecondaryPlacement::class)->handle(
            $movedTask,
            $secondary['container'],
            ReorderTaskSecondaryPlacementData::from(['position' => 1, 'status_key' => $secondary['done']->key]),
            $actor,
        );

        expectSecondarySortOrder($movedTask, $secondary['container'], 1);
        expectSecondarySortOrder($firstTask, $secondary['container'], 0);
        expectSecondarySortOrder($secondTask, $secondary['container'], 2);

        $log = $movedTask->activityLogs()->where('event', 'secondary_status_changed')->first();
        expect($log->from_status_id)->toBe($secondary['open']->id);
        expect($log->to_status_id)->toBe($secondary['done']->id);
    });

    it('shifts siblings within the same status group', function (): void {
        $main = secondaryTaskContainerFixture();
        $secondary = secondaryTaskContainerFixture();
        $firstTask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $secondTask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $thirdTask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();

        TaskContainerPlacement::factory()->for($firstTask)->for($secondary['container'])->for($secondary['open'], 'status')->create(['sort_order' => 0]);
        TaskContainerPlacement::factory()->for($secondTask)->for($secondary['container'])->for($secondary['open'], 'status')->create(['sort_order' => 1]);
        TaskContainerPlacement::factory()->for($thirdTask)->for($secondary['container'])->for($secondary['open'], 'status')->create(['sort_order' => 2]);

        app(ReorderTaskSecondaryPlacement::class)->handle(
            $thirdTask,
            $secondary['container'],
            ReorderTaskSecondaryPlacementData::from(['position' => 0, 'status_key' => null]),
            User::factory()->create(),
        );

        expectSecondarySortOrder($thirdTask, $secondary['container'], 0);
        expectSecondarySortOrder($firstTask, $secondary['container'], 1);
        expectSecondarySortOrder($secondTask, $secondary['container'], 2);
    });
});

/**
 * A board with three placed tasks in the open column at sort orders 0, 2 and 4, and a task
 * whose main container is the board at sort order 3.
 *
 * @return array<string, mixed>
 */
function reorderMixedPlacementBoard(): array
{
    $stack = Stack::factory()->create();
    $board = secondaryTaskContainerFixture($stack);
    $home = secondaryTaskContainerFixture($stack);
    $placed = [];

    foreach ([0, 2, 4] as $sortOrder) {
        $task = Task::factory()->for($home['container'])->for($home['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($task)->for($board['container'])->for($board['open'], 'status')->create(['sort_order' => $sortOrder]);
        $placed[] = $task;
    }

    $mainTask = Task::factory()->for($board['container'])->for($board['open'], 'status')->create(['sort_order' => 3]);

    return ['board' => $board, 'first' => $placed[0], 'second' => $placed[1], 'third' => $placed[2], 'mainTask' => $mainTask];
}

/**
 * @param  array<string, mixed>  $board
 * @param  list<string>  $keys
 * @return list<int>
 */
function placementSortOrders(array $board, array $keys): array
{
    return array_map(
        fn (string $key): int => TaskContainerPlacement::query()
            ->where('task_id', $board[$key]->id)
            ->where('container_id', $board['board']['container']->id)
            ->value('sort_order'),
        $keys,
    );
}

/**
 * @param  array<string, mixed>  $board
 * @param  array<string, mixed>  $input
 */
function reorderPlacementOnBoard(array $board, string $key, array $input): void
{
    app(ReorderTaskSecondaryPlacement::class)->handle(
        $board[$key],
        $board['board']['container'],
        ReorderTaskSecondaryPlacementData::from(array_merge(['position' => null, 'status_key' => null], $input)),
        User::factory()->create(),
    );
}

describe('ReorderTaskSecondaryPlacement side effects on other rows', function (): void {
    it('leaves the updated_at of the sibling placements it renumbers alone', function (): void {
        $board = reorderMixedPlacementBoard();
        $siblingPlacements = TaskContainerPlacement::query()
            ->where('container_id', $board['board']['container']->id)
            ->whereIn('task_id', [$board['first']->id, $board['second']->id])
            ->get();
        $stamps = $siblingPlacements->mapWithKeys(fn (TaskContainerPlacement $placement): array => [$placement->id => $placement->updated_at->toDateTimeString()]);
        $this->travel(1)->day();

        reorderPlacementOnBoard($board, 'third', ['position' => 0]);

        expect(placementSortOrders($board, ['third', 'first', 'second']))->toBe([0, 1, 2]);
        foreach ($siblingPlacements as $placement) {
            expect($placement->fresh()->updated_at->toDateTimeString())->toBe($stamps[$placement->id]);
        }
    });
});

describe('ReorderTaskSecondaryPlacement after_public_id placement', function (): void {
    it('places the row at the top when after_public_id is null', function (): void {
        $board = reorderMixedPlacementBoard();

        reorderPlacementOnBoard($board, 'third', ['after_public_id' => null]);

        expect(placementSortOrders($board, ['third', 'first', 'second']))->toBe([0, 1, 2]);
    });

    it('places the row right after the placement it names', function (): void {
        $board = reorderMixedPlacementBoard();

        reorderPlacementOnBoard($board, 'third', ['after_public_id' => $board['first']->public_id]);

        expect(placementSortOrders($board, ['first', 'third', 'second']))->toBe([0, 1, 2]);
    });

    it('renumbers placements and main tasks as one column when the row lands after a main task', function (): void {
        $board = reorderMixedPlacementBoard();

        reorderPlacementOnBoard($board, 'first', ['after_public_id' => $board['mainTask']->public_id]);

        expect(placementSortOrders($board, ['second', 'first', 'third']))->toBe([0, 2, 3]);
        expect($board['mainTask']->fresh()->sort_order)->toBe(1);
    });

    it('places the row at the end when after_public_id is not on the board', function (): void {
        $board = reorderMixedPlacementBoard();

        reorderPlacementOnBoard($board, 'first', ['after_public_id' => Task::factory()->create()->public_id]);

        expect(placementSortOrders($board, ['second', 'third', 'first']))->toBe([0, 2, 3]);
        expect($board['mainTask']->fresh()->sort_order)->toBe(1);
    });

    it('ignores position when after_public_id is sent', function (): void {
        $board = reorderMixedPlacementBoard();

        reorderPlacementOnBoard($board, 'first', ['position' => 0, 'after_public_id' => $board['third']->public_id]);

        expect(placementSortOrders($board, ['second', 'third', 'first']))->toBe([0, 2, 3]);
    });

    it('requires position only when after_public_id is missing', function (): void {
        expectValidationError(fn () => ReorderTaskSecondaryPlacementData::validate(['status_key' => null]), 'position');

        expect(ReorderTaskSecondaryPlacementData::validateAndCreate(['after_public_id' => null])->position)->toBeNull();
    });
});
