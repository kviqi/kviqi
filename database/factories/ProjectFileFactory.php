<?php

namespace Database\Factories;

use App\Actions\ProjectFile\Helpers\GenerateProjectFilePublicId;
use App\Enums\ProjectFileStatus;
use App\Models\Container;
use App\Models\ProjectFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A project file with no versions yet; tests that need bytes upload through `UploadProjectFile`.
 *
 * @extends Factory<ProjectFile>
 */
class ProjectFileFactory extends Factory
{
    protected $model = ProjectFile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateProjectFilePublicId::class)->handle(),
            'container_id' => Container::factory()->project(),
            'stack_id' => fn (array $attributes) => Container::query()->withoutGlobalScope('stack')->whereKey($attributes['container_id'])->value('stack_id'),
            'uploaded_by' => User::factory(),
            'name' => fake()->word().'.md',
            'status' => ProjectFileStatus::Ready,
        ];
    }
}
