<?php

namespace App\Actions\Navigation;

use App\Actions\Navigation\Data\NavigationStatusData;
use App\Actions\Navigation\Data\NavigationStatusSetData;
use App\Actions\StatusSet\Data\StatusData;
use App\Actions\StatusSet\Data\StatusSetData;
use App\Actions\StatusSet\ListStatusSets;
use App\Models\User;
use Illuminate\Support\Collection;

class ListNavigationStatusSets
{
    public function __construct(
        private readonly ListStatusSets $listStatusSets,
    ) {}

    /**
     * The status sets the sidebar shows, each with its statuses' keys and colors in sort order
     * for its color strip. The statuses load in one query with the sets.
     *
     * @return Collection<int, NavigationStatusSetData>
     */
    public function handle(User $user): Collection
    {
        return $this->listStatusSets->handle($user)
            ->map(fn (StatusSetData $statusSet): NavigationStatusSetData => new NavigationStatusSetData(
                key: $statusSet->key,
                name: $statusSet->name,
                statuses: $statusSet->statuses
                    ->toCollection()
                    ->map(fn (StatusData $status): NavigationStatusData => new NavigationStatusData(key: $status->key, color: $status->color))
                    ->values()
                    ->all(),
            ))
            ->values();
    }
}
