<?php

namespace App\Actions\Navigation;

use App\Actions\Container\Data\SidebarContainerData;
use App\Actions\Container\ListSidebarContainers;
use App\Actions\Navigation\Data\NavigationData;
use App\Actions\Navigation\Data\NavigationStatusSetData;
use App\Models\User;
use Spatie\LaravelData\DataCollection;

class GetNavigation
{
    public function __construct(
        private readonly ListSidebarContainers $listSidebarContainers,
        private readonly ListNavigationStatusSets $listNavigationStatusSets,
    ) {}

    /**
     * Return sidebar navigation payload matching Inertia shared sidebar props.
     */
    public function handle(User $user): NavigationData
    {
        $containers = $this->listSidebarContainers->handle($user);

        $statusSets = $this->listNavigationStatusSets->handle($user);

        return new NavigationData(
            containers: SidebarContainerData::collect($containers, DataCollection::class),
            status_sets: NavigationStatusSetData::collect($statusSets, DataCollection::class),
        );
    }
}
