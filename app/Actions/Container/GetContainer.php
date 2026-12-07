<?php

namespace App\Actions\Container;

use App\Actions\Container\Data\ContainerData;
use App\Models\Container;

class GetContainer
{
    /**
     * Return a single container with its status set, users, and task count.
     */
    public function handle(Container $container): ContainerData
    {
        $container->loadMissing(['statusSet.statuses', 'users', 'sprintSeries', 'savedViews']);
        $container->loadCount(['tasks as tasks_count', ...Container::openTaskCounts()]);

        return ContainerData::fromModel($container);
    }
}
