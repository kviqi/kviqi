<?php

namespace App\Actions\Container;

use App\Actions\Container\Data\SidebarContainerData;
use App\Actions\Container\Helpers\LoadSidebarContainers;
use App\Models\Container;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class ListSidebarContainers
{
    public function __construct(
        private readonly LoadSidebarContainers $loadSidebarContainers,
    ) {}

    /**
     * Return a lean, stable, visibility-scoped list for sidebar navigation.
     *
     * @param  EloquentCollection<int, Container>|null  $containers  from `LoadSidebarContainers`, when the caller has read them already
     * @return Collection<int, SidebarContainerData>
     */
    public function handle(User $user, ?EloquentCollection $containers = null): Collection
    {
        return ($containers ?? $this->loadSidebarContainers->handle($user))
            ->map(fn (Container $container) => SidebarContainerData::fromModel($container));
    }
}
