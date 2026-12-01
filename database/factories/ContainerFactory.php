<?php

namespace Database\Factories;

use App\Actions\Container\Helpers\GenerateContainerPublicId;
use App\Enums\ContainerType;
use App\Models\Container;
use App\Models\Stack;
use App\Models\StatusSet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Container>
 */
class ContainerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ContainerType::List,
            'name' => fake()->words(3, true),
            'description' => null,
            'start_date' => null,
            'end_date' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Container $container): void {
            if ($container->stack_id === null) {
                $container->stack_id = Stack::factory()->create()->id;
            }

            if ($container->status_set_id === null) {
                $container->status_set_id = StatusSet::factory()->create([
                    'stack_id' => $container->stack_id,
                ])->id;
            }

            if ($container->public_id === null) {
                $container->public_id = app(GenerateContainerPublicId::class)->handle();
            }
        });
    }

    /** State: sprint type with default 2-week window. */
    public function sprint(): static
    {
        $start = fake()->dateTimeBetween('-1 month', '+1 month');

        return $this->state([
            'type' => ContainerType::Sprint,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => (clone $start)->modify('+14 days')->format('Y-m-d'),
        ]);
    }

    /** State: project type. */
    public function project(): static
    {
        return $this->state(['type' => ContainerType::Project]);
    }

    /** State: list type (default). */
    public function list(): static
    {
        return $this->state(['type' => ContainerType::List]);
    }

    /** State: with a description. */
    public function withDescription(): static
    {
        return $this->state([
            'description' => fake()->paragraph(),
        ]);
    }
}
