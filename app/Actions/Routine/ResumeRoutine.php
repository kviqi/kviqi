<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Data\RoutineData;
use App\Actions\Routine\Helpers\BuildRoutineData;
use App\Actions\Routine\Helpers\EnsureRoutineLimits;
use App\Actions\Routine\Helpers\NextRoutineRunAt;
use App\Actions\Routine\Helpers\RecordRoutineChange;
use App\Actions\Routine\Helpers\RoutineAccess;
use App\Enums\RoutineChangeKind;
use App\Enums\RoutineStatus;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResumeRoutine
{
    public function __construct(
        private readonly RoutineAccess $routineAccess,
        private readonly EnsureRoutineLimits $ensureRoutineLimits,
        private readonly NextRoutineRunAt $nextRoutineRunAt,
        private readonly RecordRoutineChange $recordRoutineChange,
        private readonly BuildRoutineData $buildRoutineData,
    ) {}

    /**
     * Resume a paused routine from now: it is due at its schedule's next time, with its reason
     * and failures cleared. It must still fit its fences and the limits.
     *
     * @param  User  $owner  the routine's owner, as its policy checked them
     * @param  AiRun|null  $proposedBy  the agent run that proposed it, which this person approved
     *
     * @throws ValidationException when it may not run as it is, or the owner or stack is at its limit
     */
    public function handle(User $owner, AiRoutine $routine, ?AiRun $proposedBy = null): RoutineData
    {
        if ($routine->status === RoutineStatus::Active) {
            return $this->buildRoutineData->one($routine, $owner);
        }

        $resolved = $this->routineAccess->resolve($routine);

        if (is_string($resolved)) {
            throw ValidationException::withMessages(['routine' => ["It can't run because {$resolved}. Change it first."]]);
        }

        DB::transaction(function () use ($owner, $routine, $proposedBy): void {
            $this->ensureRoutineLimits->handle($owner, $routine);

            $routine->update([
                'status' => RoutineStatus::Active,
                'paused_reason' => null,
                'failure_count' => 0,
                'next_run_at' => $this->nextRoutineRunAt->after($routine->scheduleData(), now()),
            ]);

            $this->recordRoutineChange->handle($routine, $owner, RoutineChangeKind::Resumed, proposedBy: $proposedBy);
        });

        return $this->buildRoutineData->one($routine, $owner);
    }
}
