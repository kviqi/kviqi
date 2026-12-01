<?php

use App\Actions\Tag\CopyTaskTagsOnMove;
use App\Actions\Task\Data\MoveTaskToContainerData;
use App\Actions\Task\Helpers\MoveTaskToMainContainer;
use App\Actions\Task\MoveTaskToContainer;
use App\Actions\Task\UpdateTask;
use App\Enums\TagColor;
use App\Models\Container;
use App\Models\Stack;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskContainerPlacement;

describe('CopyTaskTagsOnMove action', function (): void {
    it('reuses a same-name destination tag and keeps its color', function (): void {
        $stack = Stack::factory()->create();
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $task = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        $sourceTag = Tag::factory()->for($source['container'])->create(['name' => 'Codex', 'normalized_name' => 'codex', 'color' => TagColor::Red]);
        $targetTag = Tag::factory()->for($target['container'])->create(['name' => 'CODEX', 'normalized_name' => 'codex', 'color' => TagColor::Blue]);
        $task->tags()->attach($sourceTag);

        app(CopyTaskTagsOnMove::class)->handle($task, $source['container'], $target['container']);

        expect($task->tags()->pluck('tags.id')->all())->toBe([$targetTag->id]);
        expect($targetTag->fresh()->color)->toBe(TagColor::Blue);
        expect(Tag::where('stack_id', $stack->id)->where('scope_key', 'container:'.$target['container']->id)->where('normalized_name', 'codex')->count())->toBe(1);
    });

    it('creates a missing destination tag with source color and preserves source when still placed there', function (): void {
        $stack = Stack::factory()->create();
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $task = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        TaskContainerPlacement::factory()->for($task)->for($source['container'])->for($source['open'], 'status')->create();
        $sourceTag = Tag::factory()->for($source['container'])->create(['name' => 'Codex', 'normalized_name' => 'codex', 'color' => TagColor::Pink]);
        $task->tags()->attach($sourceTag);

        app(CopyTaskTagsOnMove::class)->handle($task, $source['container'], $target['container']);

        $targetTag = Tag::where('container_id', $target['container']->id)->where('normalized_name', 'codex')->firstOrFail();
        expect($targetTag->color)->toBe(TagColor::Pink);
        expect($task->tags()->pluck('tags.id')->all())->toContain($sourceTag->id, $targetTag->id);
    });

    it('reuses a same-name global tag on move and keeps its color', function (): void {
        $stack = Stack::factory()->create();
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $task = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        $sourceTag = Tag::factory()->for($source['container'])->create(['name' => 'Codex', 'normalized_name' => 'codex', 'color' => TagColor::Red]);
        $global = Tag::factory()->create(['stack_id' => $stack->id, 'container_id' => null, 'name' => 'CODEX', 'normalized_name' => 'codex', 'color' => TagColor::Purple]);
        $task->tags()->attach($sourceTag);

        app(CopyTaskTagsOnMove::class)->handle($task, $source['container'], $target['container']);

        expect($task->tags()->pluck('tags.id')->all())->toBe([$global->id]);
        expect($global->fresh()->color)->toBe(TagColor::Purple);
        expect(Tag::where('container_id', $target['container']->id)->where('normalized_name', 'codex')->exists())->toBeFalse();
    });

    it('copies tags for a subtask when its parent is moved', function (): void {
        $stack = Stack::factory()->create();
        $actor = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $parent = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        $subtask = Task::factory()->for($source['container'])->for($source['open'], 'status')->create(['parent_task_id' => $parent->id]);
        $tag = Tag::factory()->for($source['container'])->create(['name' => 'Codex', 'normalized_name' => 'codex', 'color' => TagColor::Red]);
        $subtask->tags()->attach($tag);

        app(MoveTaskToContainer::class)->handle($parent, MoveTaskToContainerData::from(['container_public_id' => $target['container']->public_id]), $actor);

        expect($subtask->fresh()->container_id)->toBe($target['container']->id);
        expect($subtask->tags()->where('container_id', $target['container']->id)->where('normalized_name', 'codex')->exists())->toBeTrue();
        expect($subtask->tags()->where('container_id', $source['container']->id)->exists())->toBeFalse();
    });

    it('copies tags when the main container changes through task update', function (): void {
        $stack = Stack::factory()->create();
        $actor = taskActorForStack($stack);
        $source = secondaryTaskContainerFixture($stack);
        $target = secondaryTaskContainerFixture($stack);
        $task = Task::factory()->for($source['container'])->for($source['open'], 'status')->create();
        $tag = Tag::factory()->for($source['container'])->create(['name' => 'Codex', 'normalized_name' => 'codex', 'color' => TagColor::Red]);
        $task->tags()->attach($tag);

        app(UpdateTask::class)->handle($task, updateTaskData($task, ['container_public_id' => $target['container']->public_id]), $actor);

        expect($task->tags()->where('container_id', $target['container']->id)->where('normalized_name', 'codex')->exists())->toBeTrue();
    });

    it('copies tags through the sprint carry-over move action', function (): void {
        $fixture = taskFixture();
        $source = Container::factory()->sprint()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]);
        $target = Container::factory()->sprint()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]);
        $task = Task::factory()->for($source)->for($fixture['open'], 'status')->create();
        $tag = Tag::factory()->for($source)->create(['name' => 'Codex', 'normalized_name' => 'codex', 'color' => TagColor::Orange]);
        $task->tags()->attach($tag);

        app(MoveTaskToMainContainer::class)->handle($task, $target);

        expect($task->fresh()->container_id)->toBe($target->id);
        expect($task->tags()->where('container_id', $target->id)->where('normalized_name', 'codex')->firstOrFail()->color)->toBe(TagColor::Orange);
    });
});
