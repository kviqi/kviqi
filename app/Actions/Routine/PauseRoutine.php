<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Data\RoutineData;
use App\Actions\Routine\Helpers\BuildRoutineData;
use App\Actions\Routine\Helpers\RecordRoutineChange;
use App\Enums\RoutineChangeKind;
use App\Enums\RoutineStatus;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PauseRoutine
{
    public function __construct(
        private readonly RecordRoutineChange $recordRoutineChange,
        private readonly BuildRoutineData $buildRoutineData,
    ) {}

    /**
     * Pause a routine, so it doesn't start until it is resumed. A run already going finishes.
     * When a stack admin pauses someone else's, the reason says so. Pausing a paused routine
     * changes nothing.
     *
     * @param  User  $actor  the owner or a stack admin, as the policy checked them
     * @param  AiRun|null  $proposedBy  the agent run that proposed it, which this person approved
     */
    public function handle(User $actor, AiRoutine $routine, ?AiRun $proposedBy = null): RoutineData
    {
        if ($routine->status !== RoutineStatus::Paused) {
            $isOwner = (int) $routine->owner_user_id === (int) $actor->id;

            DB::transaction(function () use ($actor, $routine, $isOwner, $proposedBy): void {
                $routine->update([
                    'status' => RoutineStatus::Paused,
                    'paused_reason' => $isOwner ? null : "Paused by {$actor->name}, a stack admin.",
                    'next_run_at' => null,
                ]);

                $this->recordRoutineChange->handle($routine, $actor, RoutineChangeKind::Paused, proposedBy: $proposedBy);
            });
        }

        return $this->buildRoutineData->one($routine, $actor);
    }
}
