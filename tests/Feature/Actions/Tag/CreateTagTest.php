<?php

use App\Actions\Tag\CreateTag;
use App\Actions\Tag\Data\CreateTagData;
use App\Enums\TagColor;
use App\Enums\TagScope;
use App\Models\Tag;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

describe('CreateTag action', function (): void {
    it('creates a reusable local tag with a stable public id', function (): void {
        $fixture = taskFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($member);

        $result = app(CreateTag::class)->handle(
            $fixture['container'],
            CreateTagData::from(['name' => '  Codex  ', 'color' => 'red']),
            $member,
        );

        expect($result->public_id)->toHaveLength(10)
            ->and($result->name)->toBe('Codex')
            ->and($result->color)->toBe(TagColor::Red)
            ->and($result->scope)->toBe(TagScope::Local)
            ->and($result->container_public_id)->toBe($fixture['container']->public_id);
        expect(Tag::where('public_id', $result->public_id)->firstOrFail()->normalized_name)->toBe('codex');
    });

    it('rejects a case insensitive duplicate in the same container but permits it elsewhere', function (): void {
        $fixture = taskFixture();
        $other = secondaryTaskContainerFixture($fixture['stack']);
        $actor = $fixture['user'];
        $action = app(CreateTag::class);
        $first = $action->handle($fixture['container'], CreateTagData::from(['name' => 'Codex', 'color' => 'red']), $actor);

        expectValidationError(
            fn () => $action->handle($fixture['container'], CreateTagData::from(['name' => ' CODEX ', 'color' => 'blue']), $actor),
            'name',
        );

        $second = $action->handle($other['container'], CreateTagData::from(['name' => 'codex', 'color' => 'blue']), $actor);
        expect($second->public_id)->not->toBe($first->public_id);
    });

    it('reuses a same-name global tag and its color when creating from a container', function (): void {
        $fixture = taskFixture();
        $global = Tag::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'container_id' => null,
            'name' => 'Codex',
            'normalized_name' => 'codex',
            'color' => TagColor::Purple,
        ]);

        $result = app(CreateTag::class)->handle(
            $fixture['container'],
            CreateTagData::from(['name' => ' CODEX ', 'color' => 'red']),
            $fixture['user'],
        );

        expect($result->public_id)->toBe($global->public_id)
            ->and($result->scope)->toBe(TagScope::Global)
            ->and($result->color)->toBe(TagColor::Purple);
        expect(Tag::where('stack_id', $fixture['stack']->id)->where('normalized_name', 'codex')->count())->toBe(1);
    });

    it('validates name and palette color', function (): void {
        expectValidationError(fn () => CreateTagData::validateAndCreate(['name' => '', 'color' => 'red']), 'name');
        expectValidationError(fn () => CreateTagData::validateAndCreate(['name' => 'Codex', 'color' => 'teal']), 'color');
    });

    it('rejects an actor from another stack', function (): void {
        $fixture = taskFixture();
        $foreign = User::factory()->create();

        expect(fn () => app(CreateTag::class)->handle(
            $fixture['container'],
            CreateTagData::from(['name' => 'Private', 'color' => 'gray']),
            $foreign,
        ))->toThrow(HttpException::class);

        expect(Tag::where('name', 'Private')->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse();
    });

    it('rejects a member without access to the container', function (): void {
        $fixture = taskFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        expect(fn () => app(CreateTag::class)->handle(
            $fixture['container'],
            CreateTagData::from(['name' => 'Private', 'color' => 'gray']),
            $member,
        ))->toThrow(HttpException::class);
    });
});
