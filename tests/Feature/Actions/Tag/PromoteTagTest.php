<?php

use App\Actions\Tag\PromoteTag;
use App\Enums\TagColor;
use App\Enums\TagScope;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

describe('PromoteTag action', function (): void {
    it('merges same-name local tags across a stack into the promoted tag', function (): void {
        $fixture = taskFixture();
        $other = secondaryTaskContainerFixture($fixture['stack']);
        $source = Tag::factory()->for($fixture['container'])->create(['name' => 'Codex', 'normalized_name' => 'codex', 'color' => TagColor::Red]);
        $duplicate = Tag::factory()->for($other['container'])->create(['name' => 'CODEX', 'normalized_name' => 'codex', 'color' => TagColor::Blue]);
        $firstTask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $secondTask = Task::factory()->for($other['container'])->for($other['open'], 'status')->create();
        $firstTask->tags()->attach($source);
        $secondTask->tags()->attach($duplicate);

        $result = app(PromoteTag::class)->handle($source, $fixture['user']);

        expect($result->public_id)->toBe($source->public_id)
            ->and($result->scope)->toBe(TagScope::Global)
            ->and($result->color)->toBe(TagColor::Red);
        expect(Tag::where('stack_id', $fixture['stack']->id)->where('normalized_name', 'codex')->count())->toBe(1);
        expect($firstTask->tags()->pluck('tags.id')->all())->toBe([$source->id]);
        expect($secondTask->tags()->pluck('tags.id')->all())->toBe([$source->id]);
    });

    it('uses an existing global tag and keeps its color when promoting a duplicate', function (): void {
        $fixture = taskFixture();
        $global = Tag::factory()->create(['stack_id' => $fixture['stack']->id, 'container_id' => null, 'name' => 'Codex', 'normalized_name' => 'codex', 'color' => TagColor::Purple]);
        $local = Tag::factory()->for($fixture['container'])->create(['name' => 'CODEX', 'normalized_name' => 'codex', 'color' => TagColor::Red]);
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $task->tags()->attach($local);

        $result = app(PromoteTag::class)->handle($local, $fixture['user']);

        expect($result->public_id)->toBe($global->public_id)
            ->and($result->color)->toBe(TagColor::Purple);
        expect($task->tags()->firstOrFail()->id)->toBe($global->id);
        expect(Tag::find($local->id))->toBeNull();
    });

    it('does not merge same-name tags from another stack', function (): void {
        $fixture = taskFixture();
        $foreign = taskFixture();
        $local = Tag::factory()->for($fixture['container'])->create(['name' => 'Codex', 'normalized_name' => 'codex']);
        $foreignTag = Tag::factory()->for($foreign['container'])->create(['name' => 'Codex', 'normalized_name' => 'codex']);

        app(PromoteTag::class)->handle($local, $fixture['user']);

        expect(Tag::find($foreignTag->id)->container_id)->toBe($foreign['container']->id);
    });

    it('rejects promotion by a regular member', function (): void {
        $fixture = taskFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $tag = Tag::factory()->for($fixture['container'])->create();

        expect(fn () => app(PromoteTag::class)->handle($tag, $member))
            ->toThrow(HttpException::class);
        expect($tag->fresh()->container_id)->toBe($fixture['container']->id);
    });

    it('allows a platform admin to promote a tag outside their own stack', function (): void {
        $fixture = taskFixture();
        $platformAdmin = User::factory()->admin()->create();
        $tag = Tag::factory()->for($fixture['container'])->create();

        $result = app(PromoteTag::class)->handle($tag, $platformAdmin);

        expect($result->scope)->toBe(TagScope::Global);
        expect($tag->fresh()->stack_id)->toBe($fixture['stack']->id);
    });

    it('returns the same global tag on repeated promotion', function (): void {
        $fixture = taskFixture();
        $tag = Tag::factory()->for($fixture['container'])->create();
        $action = app(PromoteTag::class);

        $first = $action->handle($tag, $fixture['user']);
        $second = $action->handle($tag->fresh(), $fixture['user']);

        expect($second->public_id)->toBe($first->public_id);
        expect(Tag::where('stack_id', $fixture['stack']->id)->where('normalized_name', $tag->normalized_name)->count())->toBe(1);
    });
});
