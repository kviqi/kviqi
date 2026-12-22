<?php

namespace Database\Factories;

use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Models\AiAgent;
use App\Models\AiRepository;
use App\Models\Container;
use App\Models\GitHubCiTrigger;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GitHubCiTrigger>
 */
class GitHubCiTriggerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => app(GeneratePublicId::class)->unique(
                length: 10,
                modelClass: GitHubCiTrigger::class,
                withoutGlobalScope: 'stack',
            ),
            'stack_id' => Stack::factory(),
            'repository_id' => AiRepository::factory(),
            'container_id' => Container::factory(),
            'agent_id' => AiAgent::factory(),
            'created_by' => User::factory(),
            'branch' => 'main',
            'workflow_name' => null,
            'workflow_name_normalized' => '',
            'max_runs_per_hour' => GitHubCiTrigger::DEFAULT_MAX_RUNS_PER_HOUR,
            'enabled' => true,
        ];
    }

    public function disabled(): static
    {
        return $this->state(fn (): array => ['enabled' => false]);
    }
}
