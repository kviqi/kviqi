<?php

namespace Database\Factories;

use App\Actions\PullRequest\Helpers\GenerateTaskPullRequestPublicId;
use App\Enums\PullRequestChecksState;
use App\Enums\PullRequestReviewDecision;
use App\Enums\PullRequestState;
use App\Models\Task;
use App\Models\TaskPullRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskPullRequest>
 */
class TaskPullRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $owner = fake()->userName();
        $repo = fake()->slug(2);
        $number = fake()->unique()->numberBetween(1, 99999);

        return [
            'public_id' => app(GenerateTaskPullRequestPublicId::class)->handle(),
            'task_id' => Task::factory(),
            'repository_id' => null,
            'url' => "https://github.com/{$owner}/{$repo}/pull/{$number}",
            'owner' => $owner,
            'repo' => $repo,
            'number' => $number,
            'title' => null,
            'state' => null,
            'review_decision' => null,
            'checks_state' => null,
            'head_branch' => null,
            'author_login' => null,
            'last_synced_at' => null,
            'attached_by' => null,
            'run_id' => null,
        ];
    }

    /**
     * A pull request whose status was copied from GitHub just now.
     */
    public function synced(): static
    {
        return $this->state([
            'title' => fake()->sentence(4),
            'state' => PullRequestState::Open,
            'review_decision' => PullRequestReviewDecision::None,
            'checks_state' => PullRequestChecksState::Success,
            'head_branch' => 'feature/'.fake()->slug(2),
            'author_login' => fake()->userName(),
            'last_synced_at' => now(),
        ]);
    }
}
