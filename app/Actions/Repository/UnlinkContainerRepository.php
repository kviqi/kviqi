<?php

namespace App\Actions\Repository;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Repository\Data\ContainerRepositoryData;
use App\Models\Container;

class UnlinkContainerRepository
{
    public function __construct(
        private readonly GetContainerRepository $getContainerRepository,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Remove the container's repository link, if it has one.
     */
    public function handle(Container $container): ContainerRepositoryData
    {
        $container->repositoryLink()->delete();

        $this->broadcastStackChange->forStackId($container->stack_id, 'repository');

        return $this->getContainerRepository->handle($container);
    }
}
