<?php

namespace App\Actions\Agent;

use App\Actions\Agent\Data\AgentData;
use App\Actions\Agent\Helpers\LoadAgentDetails;
use App\Models\AiAgent;
use App\Models\User;
use Illuminate\Support\Collection;

class ListAgents
{
    public function __construct(
        private readonly LoadAgentDetails $loadAgentDetails,
    ) {}

    /**
     * Return the agents the user may open (see `AiAgent::viewableBy()`), ordered by name.
     *
     * @return Collection<int, AgentData>
     */
    public function handle(User $user): Collection
    {
        return $this->loadAgentDetails->query(AiAgent::query())
            ->viewableBy($user)
            ->orderBy('name')
            ->get()
            ->map(fn (AiAgent $agent) => AgentData::fromModel($agent, $user));
    }
}
