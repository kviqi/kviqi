<?php

namespace Database\Factories;

use App\Actions\AgentFollowUp\Helpers\GenerateAgentFollowUpPublicId;
use App\Enums\AgentFollowUpStatus;
use App\Models\AiAgent;
use App\Models\AiFollowUp;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiFollowUp>
 */
class AiFollowUpFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateAgentFollowUpPublicId::class)->handle(),
            'agent_id' => fn () => AiAgent::factory()->ownedBy(User::factory()->create())->create(),
            'stack_id' => fn (array $attributes) => AiAgent::query()->withoutGlobalScope('stack')->whereKey($attributes['agent_id'])->value('stack_id'),
            'requested_by' => fn (array $attributes) => AiAgent::query()->withoutGlobalScope('stack')->whereKey($attributes['agent_id'])->value('owner_user_id'),
            'task_id' => null,
            'conversation_id' => null,
            'run_id' => null,
            'due_at' => now()->addDay(),
            'note' => fake()->sentence(),
            'status' => AgentFollowUpStatus::Scheduled,
        ];
    }

    /**
     * A follow-up for this person's own agent.
     */
    public function forAgent(AiAgent $agent): static
    {
        return $this->state(fn (): array => [
            'stack_id' => $agent->stack_id,
            'agent_id' => $agent->id,
            'requested_by' => $agent->owner_user_id,
        ]);
    }

    /**
     * A follow-up whose time has come.
     */
    public function due(): static
    {
        return $this->state(fn (): array => ['due_at' => now()->subMinute()]);
    }
}
