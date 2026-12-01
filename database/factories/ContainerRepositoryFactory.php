<?php

namespace Database\Factories;

use App\Models\AiRepository;
use App\Models\Container;
use App\Models\ContainerRepository;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContainerRepository>
 */
class ContainerRepositoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'container_id' => Container::factory(),
            'repository_id' => AiRepository::factory(),
        ];
    }
}
