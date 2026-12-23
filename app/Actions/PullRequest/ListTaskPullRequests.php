<?php

namespace App\Actions\PullRequest;

use App\Actions\GitHub\Helpers\StackGitHubToken;
use App\Actions\Greptile\Helpers\GreptileMinimumScore;
use App\Actions\Greptile\Helpers\StackGreptileKey;
use App\Actions\PullRequest\Data\TaskPullRequestData;
use App\Actions\PullRequest\Helpers\QueuePullRequestRefresh;
use App\Actions\PullRequest\Helpers\ResolveTaskStackId;
use App\Models\Task;
use App\Models\TaskPullRequest;
use Illuminate\Support\Collection;

class ListTaskPullRequests
{
    public function __construct(
        private readonly StackGitHubToken $stackGitHubToken,
        private readonly StackGreptileKey $stackGreptileKey,
        private readonly GreptileMinimumScore $greptileMinimumScore,
        private readonly ResolveTaskStackId $resolveTaskStackId,
        private readonly QueuePullRequestRefresh $queuePullRequestRefresh,
    ) {}

    /**
     * The task's pull requests as stored, oldest first. When the stack has a GitHub token or a
     * Greptile key, a refresh is queued for any whose status is over a minute old; a
     * `task_pull_requests` broadcast follows if it changes.
     *
     * @return Collection<int, TaskPullRequestData>
     */
    public function handle(Task $task): Collection
    {
        $pullRequests = $task->pullRequests()
            ->with(['repository', 'attacher'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        if ($pullRequests->isEmpty()) {
            return collect();
        }

        $stackId = $this->resolveTaskStackId->handle($task);
        $hasToken = $this->stackGitHubToken->forStack($stackId) !== null;
        $hasGreptileKey = $this->stackGreptileKey->forStack($stackId) !== null;

        if ($hasToken || $hasGreptileKey) {
            $pullRequests->each(fn (TaskPullRequest $pullRequest) => $this->queuePullRequestRefresh->ifStale($stackId, $pullRequest));
        }

        $greptileMinimumScore = $hasGreptileKey ? $this->greptileMinimumScore->forStack($stackId) : null;

        return $pullRequests
            ->map(fn (TaskPullRequest $pullRequest): TaskPullRequestData => TaskPullRequestData::fromModel($pullRequest, $hasToken, $greptileMinimumScore))
            ->values();
    }
}
