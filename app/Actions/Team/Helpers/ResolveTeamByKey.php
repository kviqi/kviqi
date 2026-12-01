<?php

namespace App\Actions\Team\Helpers;

use App\Models\Team;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ResolveTeamByKey
{
    /**
     * @throws ValidationException
     */
    public function handle(User $user, ?string $key, string $field = 'team_key'): ?int
    {
        if ($key === null) {
            return null;
        }

        $query = Team::query()->where('key', $key);

        if (! $user->is_admin) {
            $query->where('stack_id', $user->stack_id);
        }

        $team = $query->first();

        if (! $team instanceof Team) {
            throw ValidationException::withMessages([
                $field => ['The selected team is invalid.'],
            ]);
        }

        return $team->id;
    }
}
