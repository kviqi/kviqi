<?php

namespace App\Actions\Repository;

use App\Actions\Repository\Data\ContainerRepositoryData;
use App\Actions\Repository\Data\RepositoryOptionData;
use App\Actions\Repository\Helpers\FindStackRepository;
use App\Models\AiRepository;
use App\Models\Container;

class GetContainerRepository
{
    public function __construct(
        private readonly FindStackRepository $findStackRepository,
    ) {}

    /**
     * The container's linked repository, and the stack's repositories to pick from.
     */
    public function handle(Container $container): ContainerRepositoryData
    {
        $repositories = $this->findStackRepository->forStack($container->stack_id)
            ->orderBy('name')
            ->get(['id', 'public_id', 'name', 'default_branch']);

        $linkedRepositoryId = $container->repositoryLink()->value('repository_id');
        $linked = $linkedRepositoryId === null ? null : $repositories->firstWhere('id', $linkedRepositoryId);

        return new ContainerRepositoryData(
            repository: $linked instanceof AiRepository ? RepositoryOptionData::fromModel($linked) : null,
            repositories: $repositories
                ->map(fn (AiRepository $repository): RepositoryOptionData => RepositoryOptionData::fromModel($repository))
                ->values()
                ->all(),
        );
    }
}
