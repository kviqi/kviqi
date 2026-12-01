<?php

namespace App\Actions\ApiRuntime;

use App\Actions\AgentFollowUp\StartDueAgentFollowUps;
use App\Actions\ApiRuntime\Helpers\ApiRunLimits;
use App\Actions\Routine\StartDueRoutines;
use App\Enums\AgentRunStatus;
use App\Enums\RuntimeKind;
use App\Models\AiRun;
use App\Models\AiRuntime;

/**
 * Starts the due follow-ups and routines of agents on API machines, as a machine's sync does for
 * its own (`SyncRuntime::claimRuns()`): an API machine never syncs, so the scheduler calls this
 * every minute (`kviqi:start-due-api-work`). Each machine runs at most
 * `ApiRunLimits::MAX_RUNNING_PER_MACHINE` runs at once; due work beyond that waits for the next
 * minute. The runs it queues start straight away on the `agents` queue (`RunApiAgentJob`).
 */
class StartDueApiWork
{
    public function __construct(
        private readonly StartDueAgentFollowUps $startDueAgentFollowUps,
        private readonly StartDueRoutines $startDueRoutines,
    ) {}

    /**
     * @return int how many runs it queued
     */
    public function handle(): int
    {
        $queued = 0;

        AiRuntime::query()
            ->withoutGlobalScopes()
            ->where('kind', RuntimeKind::Api)
            ->whereNull('revoked_at')
            ->each(function (AiRuntime $runtime) use (&$queued): void {
                $room = ApiRunLimits::MAX_RUNNING_PER_MACHINE - AiRun::query()
                    ->withoutGlobalScopes()
                    ->where('runtime_id', $runtime->id)
                    ->whereIn('status', [AgentRunStatus::Queued, AgentRunStatus::Running])
                    ->count();

                $followUps = rescue(fn () => $this->startDueAgentFollowUps->handle($runtime, $room), collect());
                $routines = rescue(fn () => $this->startDueRoutines->handle($runtime, $room - $followUps->count()), collect());

                $queued += $followUps->count() + $routines->count();
            });

        return $queued;
    }
}
