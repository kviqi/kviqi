<?php

namespace Database\Factories;

use App\Actions\Stack\Helpers\GenerateStackPublicId;
use App\Models\Stack;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stack>
 */
class StackFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Stack $stack): void {
            if ($stack->public_id === null) {
                $stack->public_id = app(GenerateStackPublicId::class)->handle();
            }
        });
    }
}
