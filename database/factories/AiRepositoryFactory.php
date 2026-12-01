<?php

namespace Database\Factories;

use App\Actions\Repository\Helpers\GenerateRepositoryPublicId;
use App\Models\AiRepository;
use App\Models\Stack;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiRepository>
 */
class AiRepositoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->userName().'/'.fake()->unique()->slug(2);

        return [
            'public_id' => app(GenerateRepositoryPublicId::class)->handle(),
            'stack_id' => Stack::factory(),
            'name' => $name,
            'remote_url' => null,
            'default_branch' => 'main',
            'setup_commands' => [],
            'test_commands' => [],
            'created_by' => null,
        ];
    }
}
