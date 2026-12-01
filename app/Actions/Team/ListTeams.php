<?php

namespace App\Actions\Team;

use App\Actions\Team\Data\TeamData;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Collection;

class ListTeams
{
    /**
     * Return all teams in the user's stack, ordered by name.
     *
     * @return Collection<int, TeamData>
     */
    public function handle(User $user): Collection
    {
        return Team::query()
            ->when(! $user->is_admin, fn ($query) => $query->where('stack_id', $user->stack_id))
            ->orderBy('name')
            ->get()
            ->map(fn (Team $team) => TeamData::fromModel($team));
    }
}
