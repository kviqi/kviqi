<?php

namespace App\Actions\Routine\Helpers;

use App\Models\AiRoutine;

class RegrantRoutineRuns
{
    /**
     * Give the routine's runs still queued or running its grant as it is now, so turning an
     * action off, changing the scope or deleting the routine (which turns every action off)
     * applies to them at once.
     */
    public function handle(AiRoutine $routine): void
    {
        $routine->runs()
            ->withoutGlobalScope('stack')
            ->active()
            ->update([
                'scope_container_id' => $routine->container_id,
                'tool_modes' => json_encode($routine->toolModes(), JSON_THROW_ON_ERROR),
                'allowed_recipients' => $routine->allowed_recipients === null ? null : json_encode($routine->allowed_recipients, JSON_THROW_ON_ERROR),
            ]);
    }
}
