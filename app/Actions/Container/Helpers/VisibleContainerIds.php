<?php

namespace App\Actions\Container\Helpers;

use App\Models\Container;
use App\Models\User;

class VisibleContainerIds
{
    public function __construct(
        private readonly ContainerViewer $containerViewer,
    ) {}

    /**
     * The ids of the containers this user can see, or null when they can see every
     * container in reach (platform and stack admins).
     *
     * @return list<int>|null
     */
    public function handle(User $user): ?array
    {
        if ($user->is_admin || $user->isStackAdmin()) {
            return null;
        }

        return array_values($this->containerViewer
            ->restrict(Container::query()->where('stack_id', $user->stack_id), $user)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }
}
