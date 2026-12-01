<?php

namespace App\Actions\AgentRun;

use App\Actions\AgentRun\Data\AgentRunData;
use App\Actions\AgentRun\Helpers\LoadAgentRunDetails;
use App\Models\AiRun;
use App\Models\Task;
use Illuminate\Support\Collection;

class ListTaskAgentRuns
{
    public function __construct(
        private readonly LoadAgentRunDetails $loadAgentRunDetails,
    ) {}

    /**
     * The task's runs, which its conversation shows with their steps. Runs that answer in a
     * conversation are private to their requester, so they are left out.
     *
     * @return Collection<int, AgentRunData>
     */
    public function handle(Task $task): Collection
    {
        return $this->loadAgentRunDetails
            ->query(AiRun::query()->ofTask($task))
            ->latest('id')
            ->get()
            ->map(fn (AiRun $run): AgentRunData => AgentRunData::fromModel($run));
    }
}
