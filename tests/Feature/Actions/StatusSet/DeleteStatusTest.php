<?php

use App\Actions\StatusSet\DeleteStatus;
use App\Models\Container;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use Illuminate\Validation\ValidationException;

describe('DeleteStatus action', function (): void {
    it('deletes an active status that is not used', function (): void {
        $set = StatusSet::factory()->create();
        Status::factory()->for($set)->open()->create();
        Status::factory()->for($set)->done()->create();
        $active = Status::factory()->for($set)->active()->create();
        $activeId = $active->id;

        app(DeleteStatus::class)->handle($active);

        expect(Status::find($activeId))->toBeNull();
    });

    it('throws ValidationException when the status is used by a task', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        $secondOpen = Status::factory()->for($set)->open()->create(['sort_order' => 1]);
        Status::factory()->for($set)->done()->create();
        $container = Container::factory()->for($set)->create();
        Task::factory()->for($container)->for($secondOpen, 'status')->create();

        expect(fn () => app(DeleteStatus::class)->handle($secondOpen))
            ->toThrow(ValidationException::class);
    });

    it('deletes a status used only by a soft-deleted task and moves that task to another status', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        $secondOpen = Status::factory()->for($set)->open()->create(['sort_order' => 1]);
        Status::factory()->for($set)->done()->create();
        $container = Container::factory()->for($set)->create();
        $task = Task::factory()->for($container)->for($secondOpen, 'status')->create();
        $task->delete(); // soft-delete

        app(DeleteStatus::class)->handle($secondOpen->fresh());

        expect(Status::find($secondOpen->id))->toBeNull();
        expect(Task::withTrashed()->find($task->id)->status_id)->toBe($open->id);
    });

    it('throws ValidationException when deleting the last open status', function (): void {
        $set = StatusSet::factory()->create();
        $onlyOpen = Status::factory()->for($set)->open()->create();
        Status::factory()->for($set)->done()->create();

        expect(fn () => app(DeleteStatus::class)->handle($onlyOpen))
            ->toThrow(ValidationException::class);
    });

    it('throws ValidationException when deleting the last done status', function (): void {
        $set = StatusSet::factory()->create();
        Status::factory()->for($set)->open()->create();
        $onlyDone = Status::factory()->for($set)->done()->create();

        expect(fn () => app(DeleteStatus::class)->handle($onlyDone))
            ->toThrow(ValidationException::class);
    });

    it('allows deleting a done status when another done exists', function (): void {
        $set = StatusSet::factory()->create();
        Status::factory()->for($set)->open()->create();
        $doneA = Status::factory()->for($set)->done()->create(['name' => 'Done A '.uniqid()]);
        Status::factory()->for($set)->done()->create(['name' => 'Done B '.uniqid()]);
        $doneAId = $doneA->id;

        app(DeleteStatus::class)->handle($doneA);

        expect(Status::find($doneAId))->toBeNull();
    });

    it('deletes a status used only by a soft-deleted secondary placement', function (): void {
        $mainSet = StatusSet::factory()->create();
        $mainOpen = Status::factory()->for($mainSet)->open()->create(['sort_order' => 0]);
        Status::factory()->for($mainSet)->done()->create(['sort_order' => 1]);
        $mainContainer = Container::factory()->for($mainSet)->create();

        $secondarySet = StatusSet::factory()->create();
        Status::factory()->for($secondarySet)->open()->create(['sort_order' => 0]);
        $secondaryOpen = Status::factory()->for($secondarySet)->open()->create(['sort_order' => 1]);
        Status::factory()->for($secondarySet)->done()->create(['sort_order' => 2]);
        $secondaryContainer = Container::factory()->for($secondarySet)->create();

        $task = Task::factory()->for($mainContainer)->for($mainOpen, 'status')->create();
        $placement = TaskContainerPlacement::factory()->for($task)->for($secondaryContainer)->for($secondaryOpen, 'status')->create();
        $placement->delete();

        app(DeleteStatus::class)->handle($secondaryOpen->fresh());

        expect(Status::find($secondaryOpen->id))->toBeNull();
        expect(TaskContainerPlacement::withTrashed()->find($placement->id))->toBeNull();
    });

    it('throws ValidationException when the status is used by a secondary placement', function (): void {
        $mainSet = StatusSet::factory()->create();
        $mainOpen = Status::factory()->for($mainSet)->open()->create(['sort_order' => 0]);
        Status::factory()->for($mainSet)->done()->create(['sort_order' => 1]);
        $mainContainer = Container::factory()->for($mainSet)->create();

        $secondarySet = StatusSet::factory()->create();
        Status::factory()->for($secondarySet)->open()->create(['sort_order' => 0]);
        $secondaryOpen = Status::factory()->for($secondarySet)->open()->create(['sort_order' => 1]);
        Status::factory()->for($secondarySet)->done()->create(['sort_order' => 2]);
        $secondaryContainer = Container::factory()->for($secondarySet)->create();

        $task = Task::factory()->for($mainContainer)->for($mainOpen, 'status')->create();
        TaskContainerPlacement::factory()->for($task)->for($secondaryContainer)->for($secondaryOpen, 'status')->create();

        expect(fn () => app(DeleteStatus::class)->handle($secondaryOpen))
            ->toThrow(ValidationException::class);
    });
    it('moves a deleted task on the removed status to another status of the same type', function (): void {
        $set = StatusSet::factory()->create();
        Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        $keptDone = Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $removedDone = Status::factory()->for($set)->done()->create(['sort_order' => 2]);
        $container = Container::factory()->for($set)->create();
        $task = Task::factory()->for($container)->for($removedDone, 'status')->create();
        $task->delete();

        app(DeleteStatus::class)->handle($removedDone->fresh());

        expect(Status::find($removedDone->id))->toBeNull();
        expect(Task::withTrashed()->find($task->id)->status_id)->toBe($keptDone->id);
    });
});
