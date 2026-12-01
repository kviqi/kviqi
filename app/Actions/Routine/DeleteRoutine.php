<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Helpers\RecordRoutineChange;
use App\Actions\Routine\Helpers\RegrantRoutineRuns;
use App\Enums\RoutineChangeKind;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteRoutine
{
    public function __construct(
        private readonly RecordRoutineChange $recordRoutineChange,
        private readonly RegrantRoutineRuns $regrantRoutineRuns,
    ) {}

    /**
     * Delete a routine, so it never runs again, and a run of it still going may change nothing
     * more. Its runs, and what they did, stay. It is kept
     * as deleted, for the change log and its runs' history.
     *
     * @param  User  $actor  the owner or a stack admin, as the policy checked them
     * @param  AiRun|null  $proposedBy  the agent run that proposed it, which this person approved
     */
    public function handle(User $actor, AiRoutine $routine, ?AiRun $proposedBy = null): void
    {
        DB::transaction(function () use ($actor, $routine, $proposedBy): void {
            $this->recordRoutineChange->handle($routine, $actor, RoutineChangeKind::Deleted, proposedBy: $proposedBy);
            $routine->update(['next_run_at' => null]);
            $routine->delete();
            $this->regrantRoutineRuns->handle($routine);
        });
    }
}
