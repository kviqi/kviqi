<?php

namespace Database\Factories;

use App\Actions\Agent\Helpers\GenerateAgentPublicId;
use App\Enums\AgentKind;
use App\Models\AiAgent;
use App\Models\AiRuntime;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiAgent>
 */
class AiAgentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateAgentPublicId::class)->handle(),
            'stack_id' => Stack::factory(),
            'user_id' => fn (array $attributes) => User::factory()->agent()->create([
                'stack_id' => $attributes['stack_id'],
            ]),
            'name' => 'Agent '.uniqid(),
            'kind' => AgentKind::Coding,
            'instructions' => null,
            'tools' => [],
            'model' => null,
            'active' => true,
        ];
    }

    /**
     * An agent that belongs to this person and runs on one of their machines.
     */
    public function ownedBy(User $owner, ?AiRuntime $runtime = null): static
    {
        return $this->state(fn (array $attributes) => [
            'stack_id' => $owner->stack_id,
            'owner_user_id' => $owner->id,
            'runtime_id' => $runtime ?? AiRuntime::factory()->ownedBy($owner)->create(),
            'tool' => 'pretend',
        ]);
    }
}
