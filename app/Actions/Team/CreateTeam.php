<?php

namespace App\Actions\Team;

use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Shared\Helpers\GenerateStackKey;
use App\Actions\Team\Data\TeamData;
use App\Actions\Team\Data\UpsertTeamData;
use App\Models\Team;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CreateTeam
{
    public function __construct(
        private readonly GenerateStackKey $generateStackKey,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Create a new team, enforcing unique name constraint within the stack.
     *
     * @throws ValidationException when the name is already taken
     */
    public function handle(User $user, UpsertTeamData $data): TeamData
    {
        if (Team::where('stack_id', $user->stack_id)->where('name', $data->name)->exists()) {
            throw ValidationException::withMessages([
                'name' => ['A team with this name already exists.'],
            ]);
        }

        $team = Team::create([
            'stack_id' => $user->stack_id,
            'name' => $data->name,
            'key' => $this->generateStackKey->resolve(
                providedKey: $data->key,
                name: $data->name,
                stackId: $user->stack_id,
                modelClass: Team::class,
            ),
        ]);

        $this->broadcastStackChange->forUser($user, 'team', $team->key);

        return TeamData::fromModel($team);
    }
}
