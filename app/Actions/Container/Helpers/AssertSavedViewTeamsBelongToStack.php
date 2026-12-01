<?php

namespace App\Actions\Container\Helpers;

use App\Actions\Container\Data\ContainerTaskFilterData;
use App\Models\Container;
use App\Models\Team;
use Illuminate\Validation\ValidationException;

class AssertSavedViewTeamsBelongToStack
{
    /**
     * @throws ValidationException when a team key is not on the container's stack
     */
    public function handle(Container $container, ContainerTaskFilterData $filters): void
    {
        if ($filters->team_keys === []) {
            return;
        }

        $knownKeys = Team::query()
            ->where('stack_id', $container->stack_id)
            ->whereIn('key', $filters->team_keys)
            ->pluck('key')
            ->all();

        if (array_diff($filters->team_keys, $knownKeys) === []) {
            return;
        }

        throw ValidationException::withMessages([
            'filters.team_keys' => ['One or more teams do not belong to this stack.'],
        ]);
    }
}
