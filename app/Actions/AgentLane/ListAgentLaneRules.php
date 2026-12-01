<?php

namespace App\Actions\AgentLane;

use App\Actions\AgentLane\Data\AgentLaneRuleData;
use App\Enums\AgentKind;
use App\Models\AgentLaneRule;
use App\Models\AiAgent;
use App\Models\Container;
use Illuminate\Support\Collection;

class ListAgentLaneRules
{
    /**
     * How each of the stack's agents works this project's board, by name: its own rule, or what it
     * does without one.
     *
     * @return Collection<int, AgentLaneRuleData>
     */
    public function handle(Container $container): Collection
    {
        $container->loadMissing('statusSet.statuses');
        $laneKeys = $container->statusSet->statuses->pluck('key');
        $rules = $container->agentLaneRules()->get()->keyBy('agent_id');
        $defaults = collect(AgentKind::cases())->mapWithKeys(fn (AgentKind $kind): array => [$kind->value => AgentLaneRule::defaultFor($container, $kind)]);

        return AiAgent::query()
            ->where('stack_id', $container->stack_id)
            ->with('user:id,avatar_emoji')
            ->orderBy('name')
            ->get()
            ->map(fn (AiAgent $agent): AgentLaneRuleData => AgentLaneRuleData::fromModels(
                $agent,
                $rules->get($agent->id) ?? $defaults[$agent->kind->value],
                $laneKeys,
            ));
    }
}
