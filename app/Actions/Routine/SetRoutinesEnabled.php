<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Data\RoutineSettingsData;
use App\Actions\Routine\Data\SetRoutinesEnabledData;
use App\Models\Stack;
use App\Models\User;

class SetRoutinesEnabled
{
    public function __construct(
        private readonly GetRoutineSettings $getRoutineSettings,
    ) {}

    /**
     * Turn routines on or off for the admin's stack. Off, nothing starts, and routines keep
     * their status; on again, due ones start, or are skipped as missed when too late.
     *
     * @param  User  $admin  a stack admin, as the `manage-stack-routines` gate checked them
     */
    public function handle(User $admin, SetRoutinesEnabledData $data): RoutineSettingsData
    {
        Stack::query()->whereKey($admin->stack_id)->update(['routines_enabled' => $data->enabled]);

        return $this->getRoutineSettings->handle($admin);
    }
}
