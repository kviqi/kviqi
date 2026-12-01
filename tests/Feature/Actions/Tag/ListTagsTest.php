<?php

use App\Actions\Tag\ListTags;
use App\Actions\Task\ListContainerTasks;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskContainerPlacement;

describe('ListTags action', function (): void {
    it('lists only the current container tags and same-stack global tags', function (): void {
        $fixture = taskFixture();
        $other = secondaryTaskContainerFixture($fixture['stack']);
        $foreign = taskFixture();
        $local = Tag::factory()->for($fixture['container'])->create();
        $global = Tag::factory()->create(['stack_id' => $fixture['stack']->id, 'container_id' => null]);
        Tag::factory()->for($other['container'])->create();
        Tag::factory()->for($foreign['container'])->create();

        $ids = collect(app(ListTags::class)->handle($fixture['container'])->all())->pluck('public_id')->all();

        expect($ids)->toContain($local->public_id, $global->public_id)
            ->and($ids)->toHaveCount(2);
    });
});

describe('ListContainerTasks tag visibility', function (): void {
    it('shows global tags and only local tags for the viewed placement', function (): void {
        $fixture = taskFixture();
        $secondary = secondaryTaskContainerFixture($fixture['stack']);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($task)->for($secondary['container'])->for($secondary['open'], 'status')->create();
        $mainTag = Tag::factory()->for($fixture['container'])->create();
        $secondaryTag = Tag::factory()->for($secondary['container'])->create();
        $globalTag = Tag::factory()->create(['stack_id' => $fixture['stack']->id, 'container_id' => null]);
        $task->tags()->attach([$mainTag->id, $secondaryTag->id, $globalTag->id]);

        $mainRow = collect(app(ListContainerTasks::class)->handle($fixture['container'], boardViewer(), false, true)->all())->firstWhere('public_id', $task->public_id);
        $secondaryRow = collect(app(ListContainerTasks::class)->handle($secondary['container'], boardViewer(), false, true)->all())->firstWhere('public_id', $task->public_id);
        $mainIds = collect($mainRow->tags->all())->pluck('public_id')->all();
        $secondaryIds = collect($secondaryRow->tags->all())->pluck('public_id')->all();

        expect($mainIds)->toContain($mainTag->public_id, $globalTag->public_id)
            ->not->toContain($secondaryTag->public_id);
        expect($secondaryIds)->toContain($secondaryTag->public_id, $globalTag->public_id)
            ->not->toContain($mainTag->public_id);
    });
});
