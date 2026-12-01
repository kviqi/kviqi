<?php

namespace App\Actions\Agent;

use App\Actions\Agent\Data\AgentData;
use App\Actions\Agent\Helpers\LoadAgentDetails;
use App\Models\AiAgent;
use App\Models\User;

class GetAgent
{
    public function __construct(
        private readonly LoadAgentDetails $loadAgentDetails,
    ) {}

    /**
     * One agent as the viewer sees it, with its machine, total cost and whether it is working.
     */
    public function handle(User $viewer, AiAgent $agent): AgentData
    {
        return AgentData::fromModel($this->loadAgentDetails->model($agent), $viewer);
    }
}
