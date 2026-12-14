<?php

namespace App\Actions\AgentRun;

use App\Actions\Agent\ListUsableAgents;
use App\Actions\AgentQuestion\Helpers\ListTaskAgentStates;
use App\Actions\AgentRun\Data\TaskAgentPanelData;
use App\Models\Task;
use App\Models\User;

class GetTaskAgentPanel
{
    public function __construct(
        private readonly ListTaskAgentRuns $listTaskAgentRuns,
        private readonly ListUsableAgents $listUsableAgents,
        private readonly ListTaskAgentStates $listTaskAgentStates,
    ) {}

    /**
     * The task's runs, which its conversation shows with their steps, and, with `$withAgents`,
     * the person's own agents they can start on it, and where agents are with it, such as
     * waiting for the person's answer. Someone who doesn't see agent runs, a guest, gets an
     * empty panel, so the task page still opens for them.
     */
    public function handle(User $user, Task $task, bool $withAgents = false): TaskAgentPanelData
    {
        if (! $user->seesAgentRuns()) {
            return new TaskAgentPanelData(runs: [], agents: $withAgents ? [] : null, agent_states: []);
        }

        return new TaskAgentPanelData(
            runs: $this->listTaskAgentRuns->handle($task)->all(),
            agents: $withAgents ? $this->listUsableAgents->handle($user)->all() : null,
            agent_states: $this->listTaskAgentStates->handle($task, $user)->all(),
        );
    }
}
