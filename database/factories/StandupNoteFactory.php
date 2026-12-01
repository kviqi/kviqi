<?php

namespace Database\Factories;

use App\Actions\Standup\Helpers\GenerateStandupNotePublicId;
use App\Enums\StandupNoteStatus;
use App\Models\Stack;
use App\Models\StandupNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StandupNote>
 */
class StandupNoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateStandupNotePublicId::class)->handle(),
            'stack_id' => Stack::factory(),
            'user_id' => User::factory(),
            'status' => StandupNoteStatus::Completed,
            'period_start' => now()->subDay(),
            'ran_at' => now(),
            'pointers' => [
                [
                    'title' => 'Moved login bug',
                    'detail' => 'Status changed from Open to In progress.',
                ],
            ],
            'error_message' => null,
            'job_id' => (string) Str::uuid(),
        ];
    }

    public function queued(): static
    {
        return $this->state([
            'status' => StandupNoteStatus::Queued,
            'ran_at' => null,
            'pointers' => null,
        ]);
    }

    public function processing(): static
    {
        return $this->state([
            'status' => StandupNoteStatus::Processing,
            'ran_at' => null,
            'pointers' => null,
        ]);
    }

    public function failed(): static
    {
        return $this->state([
            'status' => StandupNoteStatus::Failed,
            'ran_at' => null,
            'error_message' => 'Provider error',
        ]);
    }
}
