<?php

namespace Database\Factories;

use App\Actions\AgentRuntime\Helpers\GenerateAgentRuntimePublicId;
use App\Models\AiRuntime;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AiRuntime>
 */
class AiRuntimeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateAgentRuntimePublicId::class)->handle(),
            'stack_id' => Stack::factory(),
            'owner_user_id' => fn (array $attributes) => User::factory()->create([
                'stack_id' => $attributes['stack_id'],
            ]),
            'name' => 'Runtime '.uniqid(),
            'token_hash' => hash('sha256', Str::random(64)),
            'capabilities' => ['tools' => [['id' => 'pretend', 'version' => null]]],
        ];
    }

    /**
     * A machine paired by this person.
     */
    public function ownedBy(User $owner): static
    {
        return $this->state(fn (array $attributes) => [
            'stack_id' => $owner->stack_id,
            'owner_user_id' => $owner->id,
        ]);
    }

    /**
     * A machine the whole stack shares, so every agent on it is a shared agent.
     */
    public function shared(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_shared' => true,
        ]);
    }
}
