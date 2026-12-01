<?php

use App\Actions\Tag\Data\UpdateTagData;
use App\Actions\Tag\UpdateTag;
use App\Enums\TagColor;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

describe('UpdateTag action', function (): void {
    it('updates the shared definition for every assigned task', function (): void {
        $fixture = taskFixture();
        $tag = Tag::factory()->for($fixture['container'])->create(['name' => 'Codex', 'normalized_name' => 'codex', 'color' => TagColor::Red]);
        $tasks = Task::factory()->count(2)->for($fixture['container'])->for($fixture['open'], 'status')->create();
        foreach ($tasks as $task) {
            $task->tags()->attach($tag);
        }

        $result = app(UpdateTag::class)->handle($tag, UpdateTagData::from(['name' => 'Research', 'color' => 'blue']), $fixture['user']);

        expect($result->public_id)->toBe($tag->public_id)
            ->and($result->name)->toBe('Research')
            ->and($result->color)->toBe(TagColor::Blue);
        foreach ($tasks as $task) {
            expect($task->tags()->firstOrFail()->name)->toBe('Research')
                ->and($task->tags()->firstOrFail()->color)->toBe(TagColor::Blue);
        }
    });

    it('rejects a case insensitive name collision in the same scope', function (): void {
        $fixture = taskFixture();
        Tag::factory()->for($fixture['container'])->create(['name' => 'Codex', 'normalized_name' => 'codex']);
        $tag = Tag::factory()->for($fixture['container'])->create(['name' => 'Planning', 'normalized_name' => 'planning']);

        expectValidationError(
            fn () => app(UpdateTag::class)->handle($tag, UpdateTagData::from(['name' => 'CODEX', 'color' => 'pink']), $fixture['user']),
            'name',
        );
        expect($tag->fresh()->name)->toBe('Planning');
    });

    it('rejects global edits by a regular member', function (): void {
        $fixture = taskFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $tag = Tag::factory()->create(['stack_id' => $fixture['stack']->id, 'container_id' => null, 'name' => 'Global', 'normalized_name' => 'global']);

        expect(fn () => app(UpdateTag::class)->handle(
            $tag,
            UpdateTagData::from(['name' => 'Changed', 'color' => 'purple']),
            $member,
        ))->toThrow(HttpException::class);

        expect($tag->fresh()->name)->toBe('Global');
    });

    it('validates palette color', function (): void {
        expectValidationError(fn () => UpdateTagData::validateAndCreate(['name' => 'Codex', 'color' => 'teal']), 'color');
    });

    it('rejects renaming a local tag to an existing global name', function (): void {
        $fixture = taskFixture();
        Tag::factory()->create(['stack_id' => $fixture['stack']->id, 'container_id' => null, 'name' => 'Codex', 'normalized_name' => 'codex']);
        $local = Tag::factory()->for($fixture['container'])->create(['name' => 'Planning', 'normalized_name' => 'planning']);

        expectValidationError(
            fn () => app(UpdateTag::class)->handle($local, UpdateTagData::from(['name' => 'CODEX', 'color' => 'red']), $fixture['user']),
            'name',
        );
        expect($local->fresh()->name)->toBe('Planning');
    });

    it('rejects renaming a global tag to a same-name local tag anywhere in its stack', function (): void {
        $fixture = taskFixture();
        $other = secondaryTaskContainerFixture($fixture['stack']);
        Tag::factory()->for($other['container'])->create(['name' => 'Codex', 'normalized_name' => 'codex']);
        $global = Tag::factory()->create(['stack_id' => $fixture['stack']->id, 'container_id' => null, 'name' => 'Planning', 'normalized_name' => 'planning']);

        expectValidationError(
            fn () => app(UpdateTag::class)->handle($global, UpdateTagData::from(['name' => 'CODEX', 'color' => 'red']), $fixture['user']),
            'name',
        );
        expect($global->fresh()->name)->toBe('Planning');
    });
});
