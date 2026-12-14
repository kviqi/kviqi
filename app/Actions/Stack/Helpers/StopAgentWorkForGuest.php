<?php

namespace App\Actions\Stack\Helpers;

use App\Actions\AgentRun\CancelAgentRun;
use App\Actions\Routine\Helpers\RecordRoutineChange;
use App\Enums\AgentFollowUpStatus;
use App\Enums\RoutineChangeKind;
use App\Enums\RoutineStatus;
use App\Models\AiFollowUp;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\User;

/**
 * Stop the agent work someone set going before they became a guest, since a guest may not
 * start agents: their active routines are paused, and the follow-ups they asked for and the
 * runs they started that are still queued or running are cancelled. Starting a routine or
 * follow-up checks the role again, so pausing only keeps them from failing later. Nobody is
 * told in a chat with an agent, since a guest doesn't chat with agents.
 */
class StopAgentWorkForGuest
{
    public const string REASON = 'Its owner became a guest, and guests can\'t use routines.';

    public function __construct(
        private readonly RecordRoutineChange $recordRoutineChange,
        private readonly CancelAgentRun $cancelAgentRun,
    ) {}

    public function handle(User $guest): void
    {
        AiRoutine::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $guest->stack_id)
            ->where('owner_user_id', $guest->id)
            ->where('status', RoutineStatus::Active)
            ->get()
            ->each(function (AiRoutine $routine): void {
                $paused = AiRoutine::query()
                    ->withoutGlobalScope('stack')
                    ->whereKey($routine->id)
                    ->where('status', RoutineStatus::Active)
                    ->update(['status' => RoutineStatus::Paused, 'paused_reason' => self::REASON, 'next_run_at' => null]);

                if ($paused > 0) {
                    $this->recordRoutineChange->handle($routine, null, RoutineChangeKind::Paused, ['reason' => self::REASON]);
                }
            });

        AiFollowUp::query()
            ->withoutGlobalScope('stack')
            ->where('requested_by', $guest->id)
            ->where('status', AgentFollowUpStatus::Scheduled)
            ->update(['status' => AgentFollowUpStatus::Cancelled]);

        AiRun::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $guest->stack_id)
            ->where('requested_by', $guest->id)
            ->active()
            ->get()
            ->each(fn (AiRun $run): AiRun => $this->cancelAgentRun->handle($run));
    }
}
