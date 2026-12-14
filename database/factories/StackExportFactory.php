<?php

namespace Database\Factories;

use App\Enums\ExportScope;
use App\Enums\ExportStatus;
use App\Models\Stack;
use App\Models\StackExport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StackExport>
 */
class StackExportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => Str::random(10),
            'stack_id' => Stack::factory(),
            'user_id' => User::factory(),
            'scope' => ExportScope::Stack,
            'status' => ExportStatus::Queued,
        ];
    }

    /**
     * A built export whose zip is on the default disk.
     */
    public function ready(string $path = 'exports/test.zip'): static
    {
        return $this->state([
            'status' => ExportStatus::Ready,
            'disk' => (string) config('filesystems.default'),
            'path' => $path,
            'size' => 10,
            'counts' => [],
            'finished_at' => now(),
            'expires_at' => now()->addDays(7),
        ]);
    }
}
