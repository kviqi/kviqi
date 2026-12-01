<?php

namespace App\Actions\Routine\Helpers;

use App\Enums\RoutineChangeKind;
use App\Models\AiRoutine;
use App\Models\AiRoutineChange;
use App\Models\AiRun;
use App\Models\User;

class RecordRoutineChange
{
    /**
     * Add a line to the routine's change log: who did it (null for kviqi itself) and the details,
     * such as the fields an update changed, the actions turned to Do it, or why it paused.
     *
     * @param  array<string, mixed>|null  $details
     * @param  AiRun|null  $proposedBy  the agent run that proposed it, which the actor approved
     */
    public function handle(AiRoutine $routine, ?User $actor, RoutineChangeKind $change, ?array $details = null, ?AiRun $proposedBy = null): void
    {
        AiRoutineChange::create([
            'routine_id' => $routine->id,
            'stack_id' => $routine->stack_id,
            'user_id' => $actor?->id,
            'run_id' => $proposedBy?->id,
            'change' => $change,
            'details' => $details === [] ? null : $details,
        ]);
    }
}
