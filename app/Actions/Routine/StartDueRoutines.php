<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Data\RoutineScheduleData;
use App\Actions\Routine\Helpers\NextRoutineRunAt;
use App\Actions\Routine\Helpers\NotifyRoutineOwner;
use App\Actions\Routine\Helpers\PauseRoutineForReason;
use App\Actions\Routine\Helpers\QueueRoutineRun;
use App\Actions\Routine\Helpers\RoutineAccess;
use App\Enums\AgentRunStatus;
use App\Enums\RoutineFrequency;
use App\Enums\RoutineMissReason;
use App\Enums\RoutineStatus;
use App\Models\AiAgent;
use App\Models\AiRoutine;
use App\Models\AiRoutineMiss;
use App\Models\AiRun;
use App\Models\AiRuntime;
use App\Models\Stack;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class StartDueRoutines
{
    /**
     * How many due routines one sync looks at.
     */
    private const int CANDIDATE_LIMIT = 50;

    /**
     * How late a routine may still run, in hours, unless its interval is shorter.
     */
    public const int MAX_LATE_HOURS = 12;

    /**
     * What `start()` says when the due time was too long ago.
     */
    private const string MISSED = 'missed';

    public function __construct(
        private readonly NextRoutineRunAt $nextRoutineRunAt,
        private readonly RoutineAccess $routineAccess,
        private readonly QueueRoutineRun $queueRoutineRun,
        private readonly PauseRoutineForReason $pauseRoutineForReason,
        private readonly NotifyRoutineOwner $notifyRoutineOwner,
    ) {}

    /**
     * Turn due routines of this runtime's agents into queued runs, oldest first, at most one per
     * agent and at most `$room` in all, in stacks that have routines on. A routine whose last
     * run is still queued or running waits for it. Each due time starts once, even when two syncs
     * race: only the sync whose conditional update moves `next_run_at` on goes ahead. A routine
     * that came due too long ago (`MAX_LATE_HOURS`, or its interval if shorter) is skipped to its
     * next time and shows as missed. Returns the queued runs, which `SyncRuntime` claims in the
     * same sync.
     *
     * @return Collection<int, AiRun>
     */
    public function handle(AiRuntime $runtime, int $room): Collection
    {
        $runs = collect();

        if ($room <= 0) {
            return $runs;
        }

        $agentsWithRun = [];

        AiRoutine::query()
            ->withoutGlobalScope('stack')
            ->whereIn('agent_id', AiAgent::query()->withoutGlobalScope('stack')->withTrashed()->where('runtime_id', $runtime->id)->select('id'))
            ->where('status', RoutineStatus::Active)
            ->where('next_run_at', '<=', now())
            ->whereNotIn('stack_id', Stack::query()->where('routines_enabled', false)->select('id'))
            ->whereDoesntHave('runs', fn ($runs) => $runs->withoutGlobalScope('stack')->active())
            ->orderBy('next_run_at')
            ->orderBy('id')
            ->limit(self::CANDIDATE_LIMIT)
            ->get()
            ->each(function (AiRoutine $routine) use ($room, $runs, &$agentsWithRun): bool {
                if (isset($agentsWithRun[$routine->agent_id])) {
                    return true;
                }

                $run = $this->startOrReport($routine);

                if ($run !== null) {
                    $runs->push($run);
                    $agentsWithRun[$routine->agent_id] = true;
                }

                return $runs->count() < $room;
            });

        return $runs;
    }

    /**
     * A routine that fails to start is reported and waits for its next time, so it can't block
     * the ones behind it.
     */
    private function startOrReport(AiRoutine $routine): ?AiRun
    {
        try {
            return $this->start($routine);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * Claim the due time and queue the run under a lock on the routine, as `RunRoutineNow` does,
     * so a run started by hand meanwhile is never doubled. A time too late is recorded as missed,
     * and a routine that may no longer run is paused, after the lock is let go.
     */
    private function start(AiRoutine $routine): ?AiRun
    {
        $dueAt = CarbonImmutable::instance($routine->next_run_at);
        $schedule = $routine->scheduleData();
        $nextRunAt = $this->nextRoutineRunAt->after($schedule, now());

        $outcome = DB::transaction(function () use ($routine, $dueAt, $schedule, $nextRunAt): AiRun|string|null {
            $locked = AiRoutine::query()->withoutGlobalScope('stack')->whereKey($routine->id)->lockForUpdate()->first();

            if ($locked === null || $locked->status !== RoutineStatus::Active || ! $locked->next_run_at?->equalTo($dueAt) || $locked->hasRunInFlight()) {
                return null;
            }

            $locked->update(['next_run_at' => $nextRunAt]);

            if ($dueAt->diffInMinutes(now()) > $this->lateLimitHours($schedule) * 60) {
                return self::MISSED;
            }

            $resolved = $this->routineAccess->resolve($locked);

            return is_string($resolved) ? "Paused because {$resolved}." : $this->queueRoutineRun->handle($locked, $resolved);
        });

        if ($outcome === self::MISSED) {
            $this->recordMiss($routine, $dueAt, $nextRunAt);
        } elseif (is_string($outcome)) {
            $this->pauseRoutineForReason->handle($routine, $outcome);
        }

        return $outcome instanceof AiRun ? $outcome : null;
    }

    /**
     * How late it may still run: `MAX_LATE_HOURS`, or its interval when that is shorter.
     */
    private function lateLimitHours(RoutineScheduleData $schedule): int
    {
        return $schedule->frequency === RoutineFrequency::Hourly
            ? min(self::MAX_LATE_HOURS, max(1, (int) $schedule->interval))
            : self::MAX_LATE_HOURS;
    }

    /**
     * Keep the skipped time for the history, with why it was skipped: its previous run was still
     * going when it came due, or else its agent's machine was off. The owner is told the first
     * time since its last successful run, so a machine that stays off doesn't fill their inbox.
     */
    private function recordMiss(AiRoutine $routine, CarbonImmutable $dueAt, CarbonImmutable $nextRunAt): void
    {
        $previousRun = $routine->runs()->withoutGlobalScope('stack')->latest('id')->first(['id', 'status', 'updated_at']);
        $reason = $previousRun !== null && $previousRun->status->isTerminal() && $previousRun->updated_at->greaterThanOrEqualTo($dueAt)
            ? RoutineMissReason::RunStillGoing
            : RoutineMissReason::MachineOff;

        AiRoutineMiss::create([
            'routine_id' => $routine->id,
            'stack_id' => $routine->stack_id,
            'due_at' => $dueAt,
            'reason' => $reason,
        ]);

        $lastSuccessAt = $routine->runs()
            ->withoutGlobalScope('stack')
            ->where('status', AgentRunStatus::Succeeded)
            ->max('created_at');

        $missesSinceSuccess = AiRoutineMiss::query()
            ->withoutGlobalScope('stack')
            ->where('routine_id', $routine->id)
            ->when($lastSuccessAt !== null, fn ($misses) => $misses->where('created_at', '>=', $lastSuccessAt))
            ->count();

        if ($missesSinceSuccess > 1) {
            return;
        }

        $cause = $reason === RoutineMissReason::RunStillGoing
            ? 'its previous run was still going'
            : AiAgent::query()->withoutGlobalScope('stack')->withTrashed()->whereKey($routine->agent_id)->value('name')."'s machine was off";
        $timezone = $routine->scheduleData()->timezone;
        $format = fn (CarbonImmutable $time): string => $time->setTimezone($timezone)->format('D j M H:i');

        $this->notifyRoutineOwner->handle(
            $routine,
            'Skipped “'.Str::squish($routine->name)."”, due {$format($dueAt)}: {$cause}. Next run: {$format($nextRunAt)}.",
        );
    }
}
