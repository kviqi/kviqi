<?php

use App\Actions\Container\DeleteContainer;
use App\Models\Container;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use Illuminate\Validation\ValidationException;

describe('DeleteContainer action', function (): void {
    it('soft-deletes an empty container', function (): void {
        $set = StatusSet::factory()->create();
        $container = Container::factory()->for($set)->create();
        $containerId = $container->id;

        app(DeleteContainer::class)->handle($container);

        expect(Container::find($containerId))->toBeNull();
        expect(Container::withTrashed()->find($containerId))->not->toBeNull();
        expect(Container::withTrashed()->find($containerId)->deleted_at)->not->toBeNull();
    });

    it('throws ValidationException when container has tasks', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();
        Task::factory()->for($container)->for($open, 'status')->create();

        expect(fn () => app(DeleteContainer::class)->handle($container))
            ->toThrow(ValidationException::class);
    });

    it('deletes a container that has only soft-deleted tasks', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();
        $task = Task::factory()->for($container)->for($open, 'status')->create();
        $task->delete(); // soft-delete

        app(DeleteContainer::class)->handle($container->fresh());

        expect(Container::find($container->id))->toBeNull();
        expect(Task::withTrashed()->find($task->id))->not->toBeNull();
    });

    it('throws ValidationException when container has active secondary placements', function (): void {
        $mainSet = StatusSet::factory()->create();
        $mainOpen = Status::factory()->for($mainSet)->open()->create(['sort_order' => 0]);
        Status::factory()->for($mainSet)->done()->create(['sort_order' => 1]);
        $mainContainer = Container::factory()->for($mainSet)->create();

        $secondarySet = StatusSet::factory()->create();
        $secondaryOpen = Status::factory()->for($secondarySet)->open()->create(['sort_order' => 0]);
        Status::factory()->for($secondarySet)->done()->create(['sort_order' => 1]);
        $secondaryContainer = Container::factory()->for($secondarySet)->create();

        $task = Task::factory()->for($mainContainer)->for($mainOpen, 'status')->create();
        TaskContainerPlacement::factory()->for($task)->for($secondaryContainer)->for($secondaryOpen, 'status')->create();

        expect(fn () => app(DeleteContainer::class)->handle($secondaryContainer))
            ->toThrow(ValidationException::class);
    });

    it('deletes a container that has only soft-deleted secondary placements', function (): void {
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
        $placement->delete();

        app(DeleteContainer::class)->handle($secondaryContainer->fresh());

        expect(Container::find($secondaryContainer->id))->toBeNull();
    });
});
