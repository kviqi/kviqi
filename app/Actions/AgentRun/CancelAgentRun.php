<?php

namespace App\Actions\AgentRun;

use App\Actions\AgentQuestion\Helpers\ClearTaskAgentStates;
use App\Actions\AgentRun\Helpers\BroadcastAgentRunChange;
use App\Actions\Conversation\Helpers\BroadcastConversationChange;
use App\Actions\Realtime\BroadcastStackChange;
use App\Enums\AgentRunStatus;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use Illuminate\Support\Facades\DB;

class CancelAgentRun
{
    public function __construct(
        private readonly ClearTaskAgentStates $clearTaskAgentStates,
        private readonly BroadcastStackChange $broadcastStackChange,
        private readonly BroadcastAgentRunChange $broadcastAgentRunChange,
        private readonly BroadcastConversationChange $broadcastConversationChange,
    ) {}

    /**
     * Cancel a run straight away, so a stuck run can always be cleared even if its
     * daemon is gone. A daemon that is still working is told to stop on its next sync. A
     * question the agent waits on for the task is forgotten: a cancelled asking run sends no
     * question note. A plan already posted stays: cancelling a planning run that answers in its
     * thread leaves the agent planning, and only cancelling the first one forgets the plan.
     * Returns the run, which `GetAgentRun` turns into what the person sees.
     */
    public function handle(AiRun $run): AiRun
    {
        if ($run->status->isTerminal()) {
            return $run;
        }

        DB::transaction(function () use ($run): void {
            AiRunAttempt::query()
                ->where('run_id', $run->id)
                ->whereNull('finished_at')
                ->update(['status' => AgentRunStatus::Cancelled, 'finished_at' => now()]);

            AiRun::query()->whereKey($run->id)->active()->update(['status' => AgentRunStatus::Cancelled]);
        });

        $run->refresh()->loadMissing('task');

        if ($run->task_id !== null) {
            $this->clearTaskAgentStates->handle((int) $run->task_id, [(int) $run->agent_id], keepPostedPlan: true);
        }

        $this->broadcastAgentRunChange->handle($run, startedOrEnded: true);

        if ($run->task !== null) {
            $this->broadcastStackChange->forStackId($run->stack_id, 'task', $run->task->public_id);
        }

        $conversation = $run->conversation_id === null ? null : $run->conversation()->withoutGlobalScope('stack')->first();

        if ($conversation !== null) {
            $this->broadcastConversationChange->handle($conversation);
        }

        return $run;
    }
}
