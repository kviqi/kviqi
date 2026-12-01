<?php

namespace Database\Factories;

use App\Models\AgentLaneRule;
use App\Models\AiAgent;
use App\Models\Container;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AgentLaneRule>
 */
class AgentLaneRuleFactory extends Factory
{
    /**
     * Define the model's default state: a rule that moves nothing and listens on no lane.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'container_id' => Container::factory(),
            'agent_id' => AiAgent::factory(),
            'listen_status_key' => null,
            'only_when_assigned' => false,
            'start_status_key' => null,
            'done_status_key' => null,
            'changes_status_key' => null,
        ];
    }
}
