<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Data\RoutineSettingsData;
use App\Actions\Routine\Helpers\EnsureRoutineLimits;
use App\Actions\Routine\Helpers\RoutineMail;
use App\Models\Stack;
use App\Models\User;

class GetRoutineSettings
{
    public function __construct(
        private readonly RoutineMail $routineMail,
    ) {}

    /**
     * Whether routines are on for the viewer's stack, whether they may change that, whether
     * routines can send email here, and the limits.
     */
    public function handle(User $viewer): RoutineSettingsData
    {
        return new RoutineSettingsData(
            enabled: (bool) Stack::query()->whereKey($viewer->stack_id)->value('routines_enabled'),
            can_change: $viewer->can('manage-stack-routines'),
            email_available: $this->routineMail->isAvailable((int) $viewer->stack_id),
            max_active_per_person: EnsureRoutineLimits::MAX_ACTIVE_PER_PERSON,
            max_active_per_stack: EnsureRoutineLimits::MAX_ACTIVE_PER_STACK,
        );
    }
}
