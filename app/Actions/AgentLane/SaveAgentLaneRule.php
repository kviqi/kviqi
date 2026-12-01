<?php

namespace App\Actions\AgentLane;

use App\Actions\AgentLane\Data\AgentLaneRuleData;
use App\Actions\AgentLane\Data\SaveAgentLaneRuleData;
use App\Actions\AgentLane\Helpers\StartLaneAgents;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\StatusSet\Helpers\ResolveStatusByKey;
use App\Enums\AgentKind;
use App\Models\AgentLaneRule;
use App\Models\AiAgent;
use App\Models\Container;
use Illuminate\Validation\ValidationException;

class SaveAgentLaneRule
{
    public function __construct(
        private readonly ResolveStatusByKey $resolveStatusByKey,
        private readonly StartLaneAgents $startLaneAgents,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Set how an agent works this project's board. Only a code review agent keeps a changes lane,
     * and only a coding agent, which may ask questions, a waiting lane.
     * Callers check that the person may manage the project's agent lanes.
     *
     * @throws ValidationException when the agent is not in the project's stack or a lane is not in its set
     */
    public function handle(Container $container, AiAgent $agent, SaveAgentLaneRuleData $data): AgentLaneRuleData
    {
        if ($agent->stack_id !== $container->stack_id) {
            throw ValidationException::withMessages(['agent_public_id' => ['The selected agent is not available.']]);
        }

        $lanes = [];

        foreach (AgentLaneRule::LANE_FIELDS as $field) {
            $key = match ($field) {
                'changes_status_key' => $agent->kind === AgentKind::CodeReview ? $data->{$field} : null,
                'waiting_status_key' => $agent->kind === AgentKind::Coding ? $data->{$field} : null,
                default => $data->{$field},
            };
            $lanes[$field] = $this->resolveStatusByKey->handle($container, $key, $field)?->key;
        }

        $rule = AgentLaneRule::query()->updateOrCreate(
            ['container_id' => $container->id, 'agent_id' => $agent->id],
            [...$lanes, 'only_when_assigned' => $data->only_when_assigned],
        );

        $this->startLaneAgents->forgetListenedLanes($container->id);
        $this->broadcastStackChange->forStackId($container->stack_id, 'container', $container->public_id);

        return AgentLaneRuleData::fromModels($agent->loadMissing('user'), $rule, $container->statusSet->statuses->pluck('key'));
    }
}
