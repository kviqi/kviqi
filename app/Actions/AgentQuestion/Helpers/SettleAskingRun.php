<?php

namespace App\Actions\AgentQuestion\Helpers;

use App\Actions\Activity\Helpers\NotifyActivity;
use App\Enums\ActivityKind;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\AiTaskAgentState;
use App\Models\Task;

class SettleAskingRun
{
    public function __construct(
        private readonly ResumeAskedAgent $resumeAskedAgent,
        private readonly NotifyActivity $notifyActivity,
    ) {}

    /**
     * A run that asked a question on its task has ended (succeeded or failed; a cancelled one
     * has already forgotten its question). If the person answered while it was still going,
     * start the agent again now; otherwise tell them there is a question. When its question is
     * gone, answered by a tag or replaced by a newer run, there is nothing to do.
     */
    public function handle(AiRun $run, AiAgent $agent, Task $task): void
    {
        if ($this->resumeAskedAgent->resumeEarlyAnswer($run, $task)) {
            return;
        }

        $state = AiTaskAgentState::query()
            ->withoutGlobalScope('stack')
            ->with('comment:id,body')
            ->where('run_id', $run->id)
            ->first();

        if ($state !== null && $run->requester !== null) {
            $this->notifyActivity->handle(
                [$run->requester],
                $agent->user,
                ActivityKind::AgentQuestion,
                $task,
                "{$agent->name} has a question on {$task->title}",
                $state->comment?->body,
            );
        }
    }
}
