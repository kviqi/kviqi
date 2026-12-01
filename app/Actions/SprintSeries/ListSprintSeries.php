<?php

namespace App\Actions\SprintSeries;

use App\Actions\SprintSeries\Data\SprintSeriesData;
use App\Models\SprintSeries;
use App\Models\User;
use Illuminate\Support\Collection;

class ListSprintSeries
{
    /**
     * @return Collection<int, SprintSeriesData>
     */
    public function handle(User $user): Collection
    {
        $query = SprintSeries::query()
            ->with([
                'statusSet.statuses',
                'backlogContainer',
                'latestSprint',
                'currentSprint',
                'upcomingSprint',
            ])
            ->orderBy('name');

        if (! $user->is_admin) {
            $query->where('stack_id', $user->stack_id);
        }

        return $query
            ->get()
            ->map(fn (SprintSeries $series): SprintSeriesData => SprintSeriesData::fromModel($series));
    }
}
