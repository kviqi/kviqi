<?php

namespace Database\Factories;

use App\Enums\GitHubCiTriggerOutcome;
use App\Models\AiRepository;
use App\Models\GitHubCiTrigger;
use App\Models\GitHubCiTriggerEvent;
use App\Models\Stack;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GitHubCiTriggerEvent>
 */
class GitHubCiTriggerEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $runId = fake()->unique()->numberBetween(10000000, 99999999);

        return [
            'stack_id' => Stack::factory(),
            'trigger_id' => GitHubCiTrigger::factory(),
            'repository_id' => AiRepository::factory(),
            'github_delivery_id' => fake()->uuid(),
            'github_workflow_run_id' => $runId,
            'workflow_name' => 'CI',
            'branch' => 'main',
            'head_sha' => fake()->sha1(),
            'html_url' => "https://github.com/acme/web/actions/runs/{$runId}",
            'outcome' => GitHubCiTriggerOutcome::Started,
            'dedupe_key' => null,
            'task_id' => null,
            'run_id' => null,
            'reason' => null,
        ];
    }
}
