<?php

namespace Database\Factories;

use App\Models\PersonalityPreset;
use App\Models\Stack;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PersonalityPreset>
 */
class PersonalityPresetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => Str::random(10),
            'stack_id' => Stack::factory(),
            'name' => fake()->unique()->words(2, true),
            'instructions' => fake()->sentence(),
        ];
    }
}
