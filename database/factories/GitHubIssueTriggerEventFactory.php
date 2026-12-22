<?php

namespace Database\Factories;

use App\Enums\GitHubIssueTriggerOutcome;
use App\Models\AiRepository;
use App\Models\GitHubIssueTrigger;
use App\Models\GitHubIssueTriggerEvent;
use App\Models\Stack;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GitHubIssueTriggerEvent>
 */
class GitHubIssueTriggerEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $issueNumber = fake()->numberBetween(1, 5000);

        return [
            'stack_id' => Stack::factory(),
            'trigger_id' => GitHubIssueTrigger::factory(),
            'repository_id' => AiRepository::factory(),
            'github_delivery_id' => fake()->uuid(),
            'github_issue_id' => fake()->unique()->numberBetween(100000, 99999999),
            'github_issue_number' => $issueNumber,
            'github_issue_url' => "https://github.com/acme/web/issues/{$issueNumber}",
            'github_issue_title' => fake()->sentence(5),
            'label' => 'kviqi',
            'outcome' => GitHubIssueTriggerOutcome::Started,
            'dedupe_key' => null,
            'task_id' => null,
            'run_id' => null,
            'reason' => null,
        ];
    }
}
