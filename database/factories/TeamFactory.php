<?php

namespace Database\Factories;

use App\Actions\Shared\Helpers\GenerateStackKey;
use App\Models\Stack;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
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
            'name' => fake()->company().' '.uniqid(),
            'key' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Team $team): void {
            if ($team->key !== null) {
                return;
            }

            $team->key = app(GenerateStackKey::class)->fromName(
                name: $team->name,
                stackId: $team->stack_id,
                modelClass: Team::class,
            );
        });
    }
}
