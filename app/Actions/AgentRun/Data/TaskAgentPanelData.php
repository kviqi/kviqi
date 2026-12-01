<?php

namespace App\Actions\AgentRun\Data;

use App\Actions\Agent\Data\AgentData;
use App\Actions\AgentQuestion\Data\TaskAgentStateData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TaskAgentPanelData extends Data
{
    /**
     * @param  array<int, AgentRunData>  $runs
     * @param  array<int, AgentData>|null  $agents  the person's agents they can start, null unless asked for with `with_agents`
     * @param  array<int, TaskAgentStateData>  $agent_states  where agents are with the task between runs, such as waiting for an answer
     */
    public function __construct(
        #[DataCollectionOf(AgentRunData::class)]
        public readonly array $runs,
        #[DataCollectionOf(AgentData::class)]
        public readonly ?array $agents,
        #[DataCollectionOf(TaskAgentStateData::class)]
        public readonly array $agent_states = [],
    ) {}
}
