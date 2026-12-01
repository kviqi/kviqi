<?php

use App\Actions\Tag\Data\SyncTaskTagsData;
use App\Actions\Tag\SyncTaskTags;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskContainerPlacement;

describe('SyncTaskTags action', function (): void {
    it('assigns local and global tags and returns them in the task payload', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $local = Tag::factory()->for($fixture['container'])->create();
        $global = Tag::factory()->create(['stack_id' => $fixture['stack']->id, 'container_id' => null]);

        $result = app(SyncTaskTags::class)->handle($task, SyncTaskTagsData::from([
            'container_public_id' => $fixture['container']->public_id,
            'tag_public_ids' => [$local->public_id, $global->public_id],
        ]), $fixture['user']);

        expect($task->tags()->count())->toBe(2);
        expect(collect($result->tags->all())->pluck('public_id')->all())
            ->toEqualCanonicalizing([$local->public_id, $global->public_id]);
    });

    it('replaces tags in one placement without removing another placement local tag', function (): void {
        $fixture = taskFixture();
        $secondary = secondaryTaskContainerFixture($fixture['stack']);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($task)->for($secondary['container'])->for($secondary['open'], 'status')->create();
        $mainTag = Tag::factory()->for($fixture['container'])->create();
        $secondaryTag = Tag::factory()->for($secondary['container'])->create();
        $task->tags()->attach([$mainTag->id, $secondaryTag->id]);

        app(SyncTaskTags::class)->handle($task, SyncTaskTagsData::from([
            'container_public_id' => $secondary['container']->public_id,
            'tag_public_ids' => [],
        ]), $fixture['user']);

        expect($task->tags()->pluck('tags.id')->all())->toBe([$mainTag->id]);
    });

    it('rejects a local tag from a different container', function (): void {
        $fixture = taskFixture();
        $other = secondaryTaskContainerFixture($fixture['stack']);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $foreignLocal = Tag::factory()->for($other['container'])->create();

        expectValidationError(fn () => app(SyncTaskTags::class)->handle($task, SyncTaskTagsData::from([
            'container_public_id' => $fixture['container']->public_id,
            'tag_public_ids' => [$foreignLocal->public_id],
        ]), $fixture['user']), 'tag_public_ids');
        expect($task->tags()->count())->toBe(0);
    });

    it('rejects assignment through a container where the task has no placement', function (): void {
        $fixture = taskFixture();
        $other = secondaryTaskContainerFixture($fixture['stack']);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

        expectValidationError(fn () => app(SyncTaskTags::class)->handle($task, SyncTaskTagsData::from([
            'container_public_id' => $other['container']->public_id,
            'tag_public_ids' => [],
        ]), $fixture['user']), 'container_public_id');
    });

    it('validates duplicate tag ids', function (): void {
        $fixture = taskFixture();
        $tag = Tag::factory()->for($fixture['container'])->create();

        expectValidationError(fn () => SyncTaskTagsData::validateAndCreate([
            'container_public_id' => $fixture['container']->public_id,
            'tag_public_ids' => [$tag->public_id, $tag->public_id],
        ]), 'tag_public_ids.0');
    });

    it('does not duplicate assignments when the same set is submitted twice', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $tag = Tag::factory()->for($fixture['container'])->create();
        $data = SyncTaskTagsData::from([
            'container_public_id' => $fixture['container']->public_id,
            'tag_public_ids' => [$tag->public_id],
        ]);

        app(SyncTaskTags::class)->handle($task, $data, $fixture['user']);
        app(SyncTaskTags::class)->handle($task, $data, $fixture['user']);

        expect($task->tags()->count())->toBe(1);
    });
});
