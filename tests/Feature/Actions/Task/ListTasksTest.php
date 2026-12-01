<?php

use App\Actions\Task\Data\TaskData;
use App\Actions\Task\ListTasks;
use App\Models\Container;
use App\Models\Stack;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;

describe('ListTasks action', function (): void {
    it('returns a paginated result with TaskData objects', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();
        Task::factory()->for($container)->for($open, 'status')->create();
        $admin = User::factory()->admin()->create();

        $result = app(ListTasks::class)->handle($admin, $container->public_id);

        expect($result->total())->toBeGreaterThanOrEqual(1);
        expect($result->items()[0])->toBeInstanceOf(TaskData::class);
    });

    it('filters by container_id', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $containerA = Container::factory()->for($set)->create();
        $containerB = Container::factory()->for($set)->create();

        $taskA = Task::factory()->for($containerA)->for($open, 'status')->create();
        $taskB = Task::factory()->for($containerB)->for($open, 'status')->create();
        $admin = User::factory()->admin()->create();

        $result = app(ListTasks::class)->handle($admin, $containerA->public_id);

        $ids = collect($result->items())->pluck('public_id')->toArray();
        expect($ids)->toContain($taskA->public_id);
        expect($ids)->not->toContain($taskB->public_id);
    });

    it('excludes soft-deleted tasks', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();
        $task = Task::factory()->for($container)->for($open, 'status')->create();
        $task->delete();
        $admin = User::factory()->admin()->create();

        $result = app(ListTasks::class)->handle($admin, $container->public_id);

        $ids = collect($result->items())->pluck('public_id')->toArray();
        expect($ids)->not->toContain($task->public_id);
    });

    it('orders tasks by sort_order', function (): void {
        $set = StatusSet::factory()->create();
        $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
        Status::factory()->for($set)->done()->create(['sort_order' => 1]);
        $container = Container::factory()->for($set)->create();

        $task2 = Task::factory()->for($container)->for($open, 'status')->create(['sort_order' => 2]);
        $task0 = Task::factory()->for($container)->for($open, 'status')->create(['sort_order' => 0]);
        $task1 = Task::factory()->for($container)->for($open, 'status')->create(['sort_order' => 1]);
        $admin = User::factory()->admin()->create();

        $result = app(ListTasks::class)->handle($admin, $container->public_id);

        $ids = collect($result->items())->pluck('public_id')->toArray();
        $pos0 = array_search($task0->public_id, $ids);
        $pos1 = array_search($task1->public_id, $ids);
        $pos2 = array_search($task2->public_id, $ids);
        expect($pos0 < $pos1)->toBeTrue();
        expect($pos1 < $pos2)->toBeTrue();
    });

    it('includes secondary-only tasks when filtering by container_id', function (): void {
        $main = secondaryTaskContainerFixture();
        $secondary = secondaryTaskContainerFixture();
        $visibleTask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $hiddenTask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($visibleTask)->for($secondary['container'])->for($secondary['open'], 'status')->create();

        $result = app(ListTasks::class)->handle(User::factory()->admin()->create(), $secondary['container']->public_id);
        $ids = collect($result->items())->pluck('public_id')->toArray();

        expect($ids)->toContain($visibleTask->public_id);
        expect($ids)->not->toContain($hiddenTask->public_id);
    });

    it('allows non-admin users to list tasks through secondary container membership', function (): void {
        $stack = Stack::factory()->create();
        $main = secondaryTaskContainerFixture($stack);
        $secondary = secondaryTaskContainerFixture($stack);
        $visibleTask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $hiddenTask = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        $user = User::factory()->create(['stack_id' => $stack->id]);
        $secondary['container']->users()->attach($user);
        TaskContainerPlacement::factory()->for($visibleTask)->for($secondary['container'])->for($secondary['open'], 'status')->create();

        $ids = collect(app(ListTasks::class)->handle($user)->items())->pluck('public_id')->toArray();

        expect($ids)->toContain($visibleTask->public_id);
        expect($ids)->not->toContain($hiddenTask->public_id);
    });

    it('hides a main-container local tag from a secondary-only member in list payloads', function (): void {
        $fixture = taskFixture();
        $secondary = secondaryTaskContainerFixture($fixture['stack']);
        $viewer = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $secondary['container']->users()->attach($viewer);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($task)->for($secondary['container'])->for($secondary['open'], 'status')->create();
        $privateTag = Tag::factory()->for($fixture['container'])->create();
        $visibleTag = Tag::factory()->for($secondary['container'])->create();
        $task->tags()->attach([$privateTag->id, $visibleTag->id]);

        $row = collect(app(ListTasks::class)->handle($viewer, $secondary['container']->public_id)->items())
            ->firstWhere('public_id', $task->public_id);
        $ids = collect($row->tags->all())->pluck('public_id')->all();

        expect($ids)->toContain($visibleTag->public_id)
            ->not->toContain($privateTag->public_id);
    });
});
