<?php

namespace Database\Factories;

use App\Models\Stack;
use App\Models\StackGitHubSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StackGitHubSetting>
 */
class StackGitHubSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stack_id' => Stack::factory(),
            'token' => null,
            'token_login' => null,
            'token_verified_at' => null,
        ];
    }

    /**
     * A stack with a verified token.
     */
    public function withToken(): static
    {
        return $this->state([
            'token' => 'github_pat_test_token',
            'token_login' => 'octocat',
            'token_verified_at' => now(),
        ]);
    }
}
