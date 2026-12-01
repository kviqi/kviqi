<?php

namespace App\Actions\Container\Helpers;

use App\Models\Container;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * The containers a person can see, in sidebar order, with what the sidebar draws. The shared
 * Inertia props read them once and hand them to both the container list and the bookmarks.
 */
class LoadSidebarContainers
{
    public function __construct(
        private readonly ApplyVisibleContainersScope $applyVisibleContainersScope,
    ) {}

    /**
     * @return Collection<int, Container>
     */
    public function handle(User $user): Collection
    {
        return $this->applyVisibleContainersScope
            ->handle(
                Container::query()
                    ->select([
                        'id',
                        'public_id',
                        'name',
                        'type',
                        'stack_id',
                        'sprint_series_id',
                        'sprint_series_role',
                        'series_sequence',
                    ])
                    ->with(['sprintSeries:id,public_id,name']),
                $user,
            )
            ->orderByRaw('CASE WHEN sprint_series_id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sprint_series_id')
            ->orderByRaw("CASE WHEN sprint_series_role = 'backlog' THEN 0 ELSE 1 END")
            ->orderBy('series_sequence')
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }
}
