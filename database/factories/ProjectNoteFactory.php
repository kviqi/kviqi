<?php

namespace Database\Factories;

use App\Actions\ProjectNote\Helpers\GenerateProjectNotePublicId;
use App\Models\Container;
use App\Models\ProjectNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectNote>
 */
class ProjectNoteFactory extends Factory
{
    protected $model = ProjectNote::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateProjectNotePublicId::class)->handle(),
            'container_id' => Container::factory()->project(),
            'user_id' => User::factory(),
            'body' => fake()->sentence(),
            'pinned_at' => null,
            'edited_at' => null,
        ];
    }

    public function pinned(): static
    {
        return $this->state(['pinned_at' => now()]);
    }
}
