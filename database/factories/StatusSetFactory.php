<?php

namespace Database\Factories;

use App\Actions\Shared\Helpers\GenerateStackKey;
use App\Models\Stack;
use App\Models\StatusSet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StatusSet>
 */
class StatusSetFactory extends Factory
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
            'name' => fake()->sentence(3).' '.uniqid(),
            'key' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (StatusSet $statusSet): void {
            if ($statusSet->key !== null) {
                return;
            }

            $statusSet->key = app(GenerateStackKey::class)->fromName(
                name: $statusSet->name,
                stackId: $statusSet->stack_id,
                modelClass: StatusSet::class,
            );
        });
    }
}
