<?php

namespace App\Actions\Agent;

use App\Actions\AgentRun\CancelAgentRun;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\AiAgent;
use App\Models\AiRun;
use Illuminate\Support\Facades\DB;

class DeleteAgent
{
    public function __construct(
        private readonly CancelAgentRun $cancelAgentRun,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Soft-delete an agent, stop its runs, and take it off its tasks and containers.
     *
     * The user row stays, so comments, activity and run history keep their author.
     */
    public function handle(AiAgent $agent): void
    {
        $agent->runs()->active()->get()->each(fn (AiRun $run) => $this->cancelAgentRun->handle($run));

        DB::transaction(function () use ($agent): void {
            $agent->user->containers()->detach();
            $agent->user->assignedTasks()->detach();
            $agent->delete();
        });

        $this->broadcastStackChange->forStackId($agent->stack_id, 'agent', $agent->public_id);
    }
}
