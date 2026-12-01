<?php

namespace Database\Factories;

use App\Models\Skill;
use App\Models\Stack;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Skill>
 */
class SkillFactory extends Factory
{
    /**
     * A workspace skill.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->slug(2);

        return [
            'public_id' => Str::random(10),
            'stack_id' => Stack::factory(),
            'container_id' => null,
            'agent_id' => null,
            'created_by' => null,
            'name' => $name,
            'description' => "Use when the task is about {$name}.",
            'instructions' => fake()->paragraph(),
            'files' => [],
        ];
    }
}
