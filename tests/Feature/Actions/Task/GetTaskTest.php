<?php

use App\Actions\Container\Data\ContainerSummaryData;
use App\Actions\Task\GetTask;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\User;

describe('GetTask action', function (): void {
    it('exposes secondary placements on task detail output', function (): void {
        $main = secondaryTaskContainerFixture();
        $secondary = secondaryTaskContainerFixture();
        $task = Task::factory()->for($main['container'])->for($main['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($task)->for($secondary['container'])->for($secondary['done'], 'status')->create(['sort_order' => 0]);

        $result = app(GetTask::class)->handle($task);

        expect($result->main_container->public_id)->toBe($main['container']->public_id);
        expect($result->main_status->key)->toBe($main['open']->key);
        expect($result->secondary_placements)->toHaveCount(1);
        expect($result->secondary_placements->first()->container->public_id)->toBe($secondary['container']->public_id);
    });

    it('exposes subtask metadata on task detail output', function (): void {
        $fixture = taskFixture();
        $parent = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Parent']);
        Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);
        $subtask = Task::factory()->for($fixture['container'])->for($fixture['done'], 'status')->create([
            'parent_task_id' => $parent->id,
        ]);

        $parentResult = app(GetTask::class)->handle($parent);
        $subtaskResult = app(GetTask::class)->handle($subtask);

        expect($parentResult->is_subtask)->toBeFalse();
        expect($parentResult->subtasks_count)->toBe(2);
        expect($parentResult->parent)->toBeNull();

        expect($subtaskResult->is_subtask)->toBeTrue();
        expect($subtaskResult->subtasks_count)->toBe(0);
        expect($subtaskResult->parent?->public_id)->toBe($parent->public_id);
        expect($subtaskResult->parent?->title)->toBe('Parent');
    });

    it('hides another placement local tags from a secondary-only member', function (): void {
        $fixture = taskFixture();
        $secondary = secondaryTaskContainerFixture($fixture['stack']);
        $viewer = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $secondary['container']->users()->attach($viewer);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($task)->for($secondary['container'])->for($secondary['open'], 'status')->create();
        $privateTag = Tag::factory()->for($fixture['container'])->create();
        $visibleTag = Tag::factory()->for($secondary['container'])->create();
        $globalTag = Tag::factory()->create(['stack_id' => $fixture['stack']->id, 'container_id' => null]);
        $task->tags()->attach([$privateTag->id, $visibleTag->id, $globalTag->id]);

        $visibleIds = collect(app(GetTask::class)->handle($task, $viewer)->tags->all())->pluck('public_id')->all();
        $adminIds = collect(app(GetTask::class)->handle($task, $fixture['user'])->tags->all())->pluck('public_id')->all();

        expect($visibleIds)->toContain($visibleTag->public_id, $globalTag->public_id)
            ->not->toContain($privateTag->public_id);
        expect($adminIds)->toContain($privateTag->public_id, $visibleTag->public_id, $globalTag->public_id);
    });
});

describe('GetTask hidden containers', function (): void {
    it('hides the name of a hidden main container and leaves out hidden placements', function (): void {
        $fixture = hiddenMainContainerFixture();

        $result = app(GetTask::class)->handle($fixture['task'], $fixture['member']);

        expect($result->main_container->is_hidden)->toBeTrue();
        expect($result->main_container->name)->toBe(ContainerSummaryData::HIDDEN_NAME);
        expect(collect($result->secondary_placements->all())->map(fn ($placement): string => $placement->container->public_id)->all())
            ->toBe([$fixture['visible']->public_id]);
        expect(json_encode($result->toArray()))
            ->not->toContain($fixture['hidden']->name)
            ->not->toContain($fixture['otherHidden']->name);
    });

    it('shows the real main container and every placement to a stack admin', function (): void {
        $fixture = hiddenMainContainerFixture();

        $result = app(GetTask::class)->handle($fixture['task'], $fixture['admin']);

        expect($result->main_container->name)->toBe($fixture['hidden']->name);
        expect($result->main_container->is_hidden)->toBeFalse();
        expect($result->secondary_placements)->toHaveCount(2);
    });
});
