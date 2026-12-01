<?php

namespace Database\Factories;

use App\Actions\Routine\Helpers\GenerateRoutinePublicId;
use App\Enums\AgentKind;
use App\Enums\RoutinePermission;
use App\Enums\RoutineStatus;
use App\Models\AiAgent;
use App\Models\AiRoutine;
use App\Models\Container;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiRoutine>
 */
class AiRoutineFactory extends Factory
{
    /**
     * Define the model's default state: a daily routine of the owner's own general agent,
     * answering in their inbox, with every action off.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateRoutinePublicId::class)->handle(),
            'agent_id' => fn () => AiAgent::factory()->ownedBy(User::factory()->create())->create(['kind' => AgentKind::General]),
            'stack_id' => fn (array $attributes) => AiAgent::query()->withoutGlobalScope('stack')->whereKey($attributes['agent_id'])->value('stack_id'),
            'owner_user_id' => fn (array $attributes) => AiAgent::query()->withoutGlobalScope('stack')->whereKey($attributes['agent_id'])->value('owner_user_id'),
            'container_id' => null,
            'name' => fake()->words(3, true),
            'instructions' => fake()->sentence(),
            'skill_names' => [],
            'schedule' => ['frequency' => 'daily', 'timezone' => 'UTC', 'time' => '08:00', 'interval' => null, 'days' => null, 'day_of_month' => null],
            'permissions' => ['comment' => 'off', 'tasks' => 'off', 'statuses' => 'off', 'chat' => 'off', 'email' => 'off'],
            'delivery' => ['kind' => 'inbox', 'conversation' => null, 'task' => null],
            'status' => RoutineStatus::Active,
            'next_run_at' => now()->addDay(),
            'failure_count' => 0,
        ];
    }

    /**
     * A routine of this agent, owned by the agent's owner.
     */
    public function forAgent(AiAgent $agent): static
    {
        return $this->state(fn (): array => [
            'stack_id' => $agent->stack_id,
            'agent_id' => $agent->id,
            'owner_user_id' => $agent->owner_user_id,
        ]);
    }

    /**
     * A routine whose time has come.
     */
    public function due(): static
    {
        return $this->state(fn (): array => ['next_run_at' => now()->subMinute()]);
    }

    /**
     * A routine that covers this container.
     */
    public function scopedTo(Container $container): static
    {
        return $this->state(fn (): array => ['container_id' => $container->id]);
    }

    /**
     * A routine with these actions set, the others off.
     *
     * @param  array<string, RoutinePermission>  $permissions
     */
    public function allowing(array $permissions): static
    {
        return $this->state(fn (): array => ['permissions' => [
            'comment' => 'off',
            'tasks' => 'off',
            'statuses' => 'off',
            'chat' => 'off',
            'email' => 'off',
            'files' => 'off',
            ...array_map(fn (RoutinePermission $permission): string => $permission->value, $permissions),
        ]]);
    }
}
