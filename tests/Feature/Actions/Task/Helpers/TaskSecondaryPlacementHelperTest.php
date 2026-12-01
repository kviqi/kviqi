<?php

use App\Actions\Task\Helpers\TaskSecondaryPlacementHelper;
use App\Enums\StatusType;
use App\Models\Container;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use Illuminate\Validation\ValidationException;

describe('TaskSecondaryPlacementHelper', function (): void {
    it('rejects attaching a task to its main container', function (): void {
        $fixture = secondaryTaskContainerFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $helper = app(TaskSecondaryPlacementHelper::class);

        expect(fn () => $helper->ensureContainerIsSecondary($task, $fixture['container']))
            ->toThrow(ValidationException::class);
    });

    it('rejects duplicate active placements', function (): void {
        $main = secondaryTaskContainerFixture();
        $secondary = secondaryTaskContainerFixture();
        $task = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($task)->for($secondary['container'])->for($secondary['open'], 'status')->create();
        $helper = app(TaskSecondaryPlacementHelper::class);

        expect(fn () => $helper->ensureNoActivePlacement($task, $secondary['container']))
            ->toThrow(ValidationException::class);
    });

    it('resolves the first open status when none is provided', function (): void {
        $fixture = secondaryTaskContainerFixture();
        $helper = app(TaskSecondaryPlacementHelper::class);

        expect($helper->resolveStatus($fixture['container'], null)->id)->toBe($fixture['open']->id);
    });

    it('calculates the next main and placement sort orders', function (): void {
        $fixture = secondaryTaskContainerFixture();
        $firstTask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['sort_order' => 3]);
        Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['sort_order' => 7]);
        $helper = app(TaskSecondaryPlacementHelper::class);

        expect($helper->nextMainTaskSortOrder($fixture['container']->id, $fixture['open']->id))->toBe(8);
        expect($helper->nextMainTaskSortOrder($fixture['container']->id, $fixture['open']->id, $firstTask->id))->toBe(8);

        TaskContainerPlacement::factory()->for($firstTask)->for($fixture['container'])->for($fixture['done'], 'status')->create(['sort_order' => 2]);
        expect($helper->nextPlacementSortOrder($fixture['container']->id, $fixture['done']->id))->toBe(3);
    });

    it('remaps active status to open when the target set has no active status', function (): void {
        $setA = StatusSet::factory()->create();
        $active = Status::factory()->for($setA)->active()->create(['sort_order' => 1]);
        Status::factory()->for($setA)->open()->create(['sort_order' => 0]);
        $containerA = Container::factory()->for($setA)->create();
        $task = Task::factory()->for($containerA)->for($active, 'status')->create();

        $setB = StatusSet::factory()->create();
        $openB = Status::factory()->for($setB)->open()->create(['sort_order' => 0]);
        Status::factory()->for($setB)->done()->create(['sort_order' => 1]);
        $containerB = Container::factory()->for($setB)->create();

        $remapped = app(TaskSecondaryPlacementHelper::class)->remapStatusOnContainerMove($task, $containerB);

        expect($remapped->id)->toBe($openB->id);
        expect($remapped->type)->toBe(StatusType::Open);
    });

    it('orders sibling ids with the moved item at the requested position', function (): void {
        $ordered = app(TaskSecondaryPlacementHelper::class)->orderedSiblingIdsWithMovedItem([10, 20, 30], 99, 1);

        expect($ordered)->toBe([10, 99, 20, 30]);
    });
});
