<?php

namespace App\Actions\AgentRun;

use App\Actions\AgentRun\Data\AgentRunData;
use App\Actions\AgentRun\Helpers\LoadAgentRunDetails;
use App\Models\AiRun;

class GetAgentRun
{
    public function __construct(
        private readonly LoadAgentRunDetails $loadAgentRunDetails,
    ) {}

    /**
     * A single run, with its agent, timing, progress and answer.
     */
    public function handle(AiRun $run): AgentRunData
    {
        return AgentRunData::fromModel($this->loadAgentRunDetails->model($run));
    }
}
