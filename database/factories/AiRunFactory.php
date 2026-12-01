<?php

namespace Database\Factories;

use App\Actions\AgentRun\Helpers\GenerateAgentRunPublicId;
use App\Enums\AgentRunStatus;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiRun>
 */
class AiRunFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateAgentRunPublicId::class)->handle(),
            'stack_id' => Stack::factory(),
            'agent_id' => fn (array $attributes) => AiAgent::factory()->create([
                'stack_id' => $attributes['stack_id'],
            ]),
            'requested_by' => fn (array $attributes) => User::factory()->create([
                'stack_id' => $attributes['stack_id'],
            ]),
            'status' => AgentRunStatus::Queued,
            'prompt' => 'Do the work',
            'agent_snapshot' => ['name' => 'Agent', 'kind' => 'coding', 'instructions' => null, 'tools' => [], 'model' => null],
        ];
    }
}
