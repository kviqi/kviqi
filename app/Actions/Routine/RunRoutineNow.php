<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Data\RoutineRunData;
use App\Actions\Routine\Helpers\EnsureRoutineLimits;
use App\Actions\Routine\Helpers\QueueRoutineRun;
use App\Actions\Routine\Helpers\RecordRoutineChange;
use App\Actions\Routine\Helpers\RoutineAccess;
use App\Enums\RoutineChangeKind;
use App\Enums\RoutineHistoryKind;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RunRoutineNow
{
    public function __construct(
        private readonly EnsureRoutineLimits $ensureRoutineLimits,
        private readonly RoutineAccess $routineAccess,
        private readonly QueueRoutineRun $queueRoutineRun,
        private readonly RecordRoutineChange $recordRoutineChange,
    ) {}

    /**
     * Queue one run of the routine now, outside its schedule, which stays as it is. It starts
     * when its agent's machine next checks in, as any run does. Nothing starts while one of its
     * runs is still going, or while routines are off for the stack.
     *
     * @param  User  $owner  the routine's owner, as its policy checked them
     *
     * @throws ValidationException when it may not run now, saying why
     */
    public function handle(User $owner, AiRoutine $routine): RoutineRunData
    {
        $this->ensureRoutineLimits->ensureEnabled($owner);

        $resolved = $this->routineAccess->resolve($routine);

        if (is_string($resolved)) {
            throw ValidationException::withMessages(['routine' => ["It can't run because {$resolved}."]]);
        }

        $run = DB::transaction(function () use ($owner, $routine, $resolved): AiRun {
            AiRoutine::query()->withoutGlobalScope('stack')->whereKey($routine->id)->lockForUpdate()->first(['id']);

            if ($routine->hasRunInFlight()) {
                throw ValidationException::withMessages([
                    'routine' => ['It is already running. Wait for that run to finish.'],
                ]);
            }

            $run = $this->queueRoutineRun->handle($routine, $resolved);
            $this->recordRoutineChange->handle($routine, $owner, RoutineChangeKind::RanNow);

            return $run;
        });

        return new RoutineRunData(
            kind: RoutineHistoryKind::Run,
            at: $run->created_at->toIso8601String(),
            run_public_id: $run->public_id,
            status: $run->status,
        );
    }
}
