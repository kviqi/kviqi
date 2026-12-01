<?php

namespace Database\Factories;

use App\Actions\ContainerBrief\Helpers\GenerateContainerBriefPublicId;
use App\Enums\ContainerBriefStatus;
use App\Models\Container;
use App\Models\ContainerBrief;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ContainerBrief>
 */
class ContainerBriefFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GenerateContainerBriefPublicId::class)->handle(),
            'stack_id' => Stack::factory(),
            'container_id' => Container::factory(),
            'user_id' => User::factory(),
            'status' => ContainerBriefStatus::Completed,
            'ran_at' => now(),
            'summary' => [
                'focus' => 'Ship the login fixes.',
                'finished' => [
                    ['title' => 'Login bug', 'detail' => 'Moved to Done.'],
                ],
                'unfinished' => [],
                'in_progress' => [],
                'needs_action' => [],
            ],
            'error_message' => null,
            'job_id' => (string) Str::uuid(),
        ];
    }

    public function queued(): static
    {
        return $this->state([
            'status' => ContainerBriefStatus::Queued,
            'ran_at' => null,
            'summary' => null,
        ]);
    }
}
