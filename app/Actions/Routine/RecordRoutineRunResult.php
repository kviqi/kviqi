<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Helpers\PauseRoutineForReason;
use App\Enums\AgentRunStatus;
use App\Models\AiRoutine;
use App\Models\AiRun;
use Illuminate\Support\Facades\DB;

class RecordRoutineRunResult
{
    /**
     * How many failed runs in a row pause a routine.
     */
    public const int MAX_FAILURES_IN_A_ROW = 3;

    public const string FAILURES_REASON = 'Paused after '.self::MAX_FAILURES_IN_A_ROW.' failed runs in a row.';

    public function __construct(
        private readonly PauseRoutineForReason $pauseRoutineForReason,
    ) {}

    /**
     * Count a finished run of a routine: a success clears its failures, and a failure adds one,
     * pausing it at `MAX_FAILURES_IN_A_ROW`. A cancelled run doesn't count, and nor does any run
     * that no routine started.
     */
    public function handle(AiRun $run): void
    {
        if ($run->routine_id === null || ! in_array($run->status, [AgentRunStatus::Succeeded, AgentRunStatus::Failed], true)) {
            return;
        }

        $routines = AiRoutine::query()->withoutGlobalScope('stack')->whereKey($run->routine_id);

        if ($run->status === AgentRunStatus::Succeeded) {
            $routines->update(['failure_count' => 0]);

            return;
        }

        $routines->update(['failure_count' => DB::raw('failure_count + 1')]);
        $routine = (clone $routines)->where('failure_count', '>=', self::MAX_FAILURES_IN_A_ROW)->first();

        if ($routine !== null) {
            $this->pauseRoutineForReason->handle($routine, self::FAILURES_REASON);
        }
    }
}
