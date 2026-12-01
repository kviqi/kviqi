<?php

namespace App\Actions\Agent\Helpers;

use App\Models\AiAgent;
use Illuminate\Database\Eloquent\Builder;

/**
 * Loads what `AgentData` reads: the owner, the machine, the agent's user for its picture,
 * what its runs have cost and whether it is working.
 */
class LoadAgentDetails
{
    /** @var list<string> */
    private const array RELATIONS = ['owner', 'runtime', 'user'];

    /**
     * @param  Builder<AiAgent>  $agents
     * @return Builder<AiAgent>
     */
    public function query(Builder $agents): Builder
    {
        return $agents
            ->with(self::RELATIONS)
            ->withSum('runs', 'cost_usd')
            ->withIsWorking();
    }

    public function model(AiAgent $agent): AiAgent
    {
        return $agent
            ->load(self::RELATIONS)
            ->loadSum('runs', 'cost_usd')
            ->loadIsWorking();
    }
}
