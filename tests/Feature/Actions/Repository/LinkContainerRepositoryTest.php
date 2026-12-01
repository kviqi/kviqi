<?php

use App\Actions\Repository\Data\LinkContainerRepositoryData;
use App\Actions\Repository\GetContainerRepository;
use App\Actions\Repository\LinkContainerRepository;
use App\Actions\Repository\UnlinkContainerRepository;
use App\Models\AiRepository;
use App\Models\ContainerRepository;

describe('LinkContainerRepository action', function (): void {
    it('links a stack repository to the container', function (): void {
        $fixture = stackFixture();
        $repository = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/web']);

        $result = app(LinkContainerRepository::class)->handle(
            $fixture['container'],
            LinkContainerRepositoryData::from(['repository_public_id' => $repository->public_id]),
        );

        expect($result->repository?->public_id)->toBe($repository->public_id)
            ->and(collect($result->repositories)->pluck('name')->all())->toBe(['acme/web'])
            ->and($fixture['container']->repositoryLink()->value('repository_id'))->toBe($repository->id);
    });

    it('replaces the repository linked before', function (): void {
        $fixture = stackFixture();
        $first = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id]);
        $second = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id]);
        ContainerRepository::factory()->create(['container_id' => $fixture['container']->id, 'repository_id' => $first->id]);

        $result = app(LinkContainerRepository::class)->handle(
            $fixture['container'],
            LinkContainerRepositoryData::from(['repository_public_id' => $second->public_id]),
        );

        expect($result->repository?->public_id)->toBe($second->public_id)
            ->and(ContainerRepository::query()->where('container_id', $fixture['container']->id)->pluck('repository_id')->all())->toBe([$second->id]);
    });

    it('rejects a repository from another stack', function (): void {
        $fixture = stackFixture();
        $foreign = AiRepository::factory()->create();

        expectValidationError(
            fn () => app(LinkContainerRepository::class)->handle(
                $fixture['container'],
                LinkContainerRepositoryData::from(['repository_public_id' => $foreign->public_id]),
            ),
            'repository_public_id',
        );

        expect($fixture['container']->repositoryLink()->exists())->toBeFalse();
    });
});

describe('UnlinkContainerRepository action', function (): void {
    it('removes the link and keeps the repository', function (): void {
        $fixture = stackFixture();
        $repository = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id]);
        ContainerRepository::factory()->create(['container_id' => $fixture['container']->id, 'repository_id' => $repository->id]);

        $result = app(UnlinkContainerRepository::class)->handle($fixture['container']);

        expect($result->repository)->toBeNull()
            ->and(collect($result->repositories)->pluck('public_id')->all())->toBe([$repository->public_id])
            ->and($fixture['container']->repositoryLink()->exists())->toBeFalse();
    });

    it('does nothing for a container without a link', function (): void {
        $fixture = stackFixture();

        expect(app(UnlinkContainerRepository::class)->handle($fixture['container'])->repository)->toBeNull();
    });
});

describe('GetContainerRepository action', function (): void {
    it('offers only the container stack repositories', function (): void {
        $fixture = stackFixture();
        AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/web']);
        AiRepository::factory()->create(['name' => 'other/repo']);

        $result = app(GetContainerRepository::class)->handle($fixture['container']);

        expect($result->repository)->toBeNull()
            ->and(collect($result->repositories)->pluck('name')->all())->toBe(['acme/web']);
    });
});
