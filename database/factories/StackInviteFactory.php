<?php

namespace Database\Factories;

use App\Enums\StackRole;
use App\Models\Stack;
use App\Models\StackInvite;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StackInvite>
 */
class StackInviteFactory extends Factory
{
    protected $model = StackInvite::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stack_id' => Stack::factory(),
            'invited_by' => User::factory(),
            'email' => fake()->unique()->safeEmail(),
            'stack_role' => StackRole::Member,
            'expires_at' => now()->addDays(7),
            'accepted_at' => null,
        ];
    }

    public function accepted(): static
    {
        return $this->state(['accepted_at' => now()]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subDay()]);
    }
}
