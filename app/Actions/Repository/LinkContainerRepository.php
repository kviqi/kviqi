<?php

namespace App\Actions\Repository;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Repository\Data\ContainerRepositoryData;
use App\Actions\Repository\Data\LinkContainerRepositoryData;
use App\Actions\Repository\Helpers\FindStackRepository;
use App\Models\Container;
use App\Models\ContainerRepository;
use Illuminate\Validation\ValidationException;

class LinkContainerRepository
{
    public function __construct(
        private readonly FindStackRepository $findStackRepository,
        private readonly GetContainerRepository $getContainerRepository,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Link a repository to the container, replacing any repository linked before.
     *
     * @throws ValidationException when the repository is not one of the container's stack
     */
    public function handle(Container $container, LinkContainerRepositoryData $data): ContainerRepositoryData
    {
        $repository = $this->findStackRepository->byPublicId($container->stack_id, $data->repository_public_id);

        if ($repository === null) {
            throw ValidationException::withMessages([
                'repository_public_id' => ['Pick one of the stack\'s repositories.'],
            ]);
        }

        ContainerRepository::query()->updateOrCreate(
            ['container_id' => $container->id],
            ['repository_id' => $repository->id],
        );

        $this->broadcastStackChange->forStackId($container->stack_id, 'repository', $repository->public_id);

        return $this->getContainerRepository->handle($container);
    }
}
