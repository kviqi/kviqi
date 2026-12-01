<?php

namespace Database\Factories;

use App\Models\ProjectFile;
use App\Models\ProjectFileVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectFileVersion>
 */
class ProjectFileVersionFactory extends Factory
{
    protected $model = ProjectFileVersion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'file_id' => ProjectFile::factory(),
            'number' => 1,
            'disk' => 'files',
            'path' => fake()->uuid(),
            'mime_type' => 'text/markdown',
            'size' => 10,
            'sha256' => hash('sha256', fake()->uuid()),
        ];
    }
}
