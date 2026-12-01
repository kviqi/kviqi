<?php

namespace App\Actions\Team;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Team\Data\TeamData;
use App\Actions\Team\Data\UpsertTeamData;
use App\Models\Team;
use Illuminate\Validation\ValidationException;

class UpdateTeam
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Update a team's name, enforcing uniqueness within the stack.
     *
     * @throws ValidationException when the name is already taken by another team
     */
    public function handle(Team $team, UpsertTeamData $data): TeamData
    {
        if (Team::where('stack_id', $team->stack_id)
            ->where('name', $data->name)
            ->where('id', '!=', $team->id)
            ->exists()) {
            throw ValidationException::withMessages([
                'name' => ['A team with this name already exists.'],
            ]);
        }

        $team->update(['name' => $data->name]);

        $this->broadcastStackChange->forStackId((int) $team->stack_id, 'team', $team->key);

        return TeamData::fromModel($team->refresh());
    }
}
