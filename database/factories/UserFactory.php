<?php

namespace Database\Factories;

use App\Enums\StackRole;
use App\Enums\UserKind;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stack_id' => Stack::factory(),
            'stack_role' => StackRole::Member,
            'name' => fake()->name(),
            'email' => uniqid().'.'.fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'is_admin' => false,
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * Indicate that the user is a stack administrator.
     */
    public function stackAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'stack_role' => StackRole::Admin,
        ]);
    }

    /**
     * A guest, who sees only the containers they are a member of.
     */
    public function guest(): static
    {
        return $this->state(fn (array $attributes) => [
            'stack_role' => StackRole::Guest,
        ]);
    }

    /**
     * Indicate that the user is the non-login identity of an agent.
     */
    public function agent(): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => UserKind::Agent,
            'email' => 'agent-'.uniqid().'@agents.invalid',
            'password' => Str::random(64),
        ]);
    }

    /**
     * Indicate that the user is the non-login identity of a tool connected to a channel.
     */
    public function integration(): static
    {
        return $this->state(fn (array $attributes) => [
            'kind' => UserKind::Integration,
            'email' => 'tool-'.uniqid().'@tools.invalid',
            'password' => Str::random(64),
        ]);
    }

    /**
     * Indicate that the user is a platform administrator.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_admin' => true,
            'stack_role' => StackRole::Admin,
        ]);
    }
}
