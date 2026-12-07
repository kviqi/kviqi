<?php

namespace App\Actions\Container;

use App\Actions\Container\Data\ContainerData;
use App\Actions\Container\Helpers\ApplyVisibleContainersScope;
use App\Enums\ContainerType;
use App\Models\Container;
use App\Models\User;
use Illuminate\Support\Collection;

class ListContainers
{
    public function __construct(
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
    ) {}

    /**
     * Return containers with their status sets and users.
     *
     * Stack admins receive all containers in their stack; members receive only
     * containers they are members of. Platform admins receive all containers.
     * Filtering by type is applied on top of that scope.
     *
     * @return Collection<int, ContainerData>
     */
    public function handle(User $user, ?ContainerType $type = null): Collection
    {
        $query = Container::with(['statusSet.statuses', 'users'])
            ->withCount(['tasks as tasks_count', ...Container::openTaskCounts()]);

        $this->applyVisibleContainersScope->handle($query, $user);

        return $query
            ->when($type !== null, fn ($builder) => $builder->where('type', $type->value))
            ->orderBy('name')
            ->get()
            ->map(fn (Container $container) => ContainerData::fromModel($container));
    }
}
