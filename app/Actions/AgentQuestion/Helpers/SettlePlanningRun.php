<?php

namespace App\Actions\AgentQuestion\Helpers;

use App\Actions\Activity\Helpers\NotifyActivity;
use App\Enums\ActivityKind;
use App\Enums\TaskAgentState;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\AiTaskAgentState;
use App\Models\Task;
use App\Models\TaskComment;

class SettlePlanningRun
{
    public function __construct(
        private readonly ResumeAskedAgent $resumeAskedAgent,
        private readonly NotifyActivity $notifyActivity,
    ) {}

    /**
     * A planning run has ended and `PostAgentRunResult` has posted what it said. The first
     * planning run's answer is the plan (`$plan`, a top-level comment marked as one): the agent,
     * planning the task since that run was queued, now has its plan there, and the person it
     * waits for is told. They answer in the plan's thread or start the work (`StartAgentWork`).
     * A first planning run that failed (`$plan` null) leaves no plan. Then a comment for the
     * agent that came while the run was going, a reply or a tag, gets its answer now. When the
     * plan is gone, forgotten or replaced by a work run, there is nothing to do.
     */
    public function handle(AiRun $run, AiAgent $agent, Task $task, ?TaskComment $plan): void
    {
        $state = AiTaskAgentState::query()
            ->withoutGlobalScope('stack')
            ->with('waitingFor')
            ->where('run_id', $run->id)
            ->where('state', TaskAgentState::Planning)
            ->first();

        if ($state === null) {
            return;
        }

        if ($state->comment_id === null) {
            if ($plan === null) {
                $state->delete();

                return;
            }

            $state->update(['comment_id' => $plan->id]);

            if ($state->waitingFor !== null) {
                $this->notifyActivity->handle([$state->waitingFor], $agent->user, ActivityKind::AgentPlan, $task, "{$agent->name} has a plan for {$task->title}", $plan->body);
            }
        }

        $this->resumeAskedAgent->resumeEarlyAnswer($run, $task);
    }
}
