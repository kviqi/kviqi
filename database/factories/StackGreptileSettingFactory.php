<?php

namespace Database\Factories;

use App\Models\Stack;
use App\Models\StackGreptileSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StackGreptileSetting>
 */
class StackGreptileSettingFactory extends Factory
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
            'api_key' => null,
            'api_key_verified_at' => null,
        ];
    }

    /**
     * A stack with a verified key.
     */
    public function withKey(): static
    {
        return $this->state([
            'api_key' => 'greptile_test_key',
            'api_key_verified_at' => now(),
        ]);
    }
}
