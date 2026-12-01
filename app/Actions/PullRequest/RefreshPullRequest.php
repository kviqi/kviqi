<?php

namespace App\Actions\PullRequest;

use App\Actions\GitHub\Helpers\GitHubClient;
use App\Actions\GitHub\Helpers\StackGitHubToken;
use App\Actions\PullRequest\Helpers\SummarizePullRequestStatus;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\Stack;
use App\Models\TaskPullRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class RefreshPullRequest
{
    /** @var list<string> */
    private const array STATUS_COLUMNS = ['title', 'state', 'review_decision', 'checks_state', 'head_branch', 'author_login'];

    public function __construct(
        private readonly StackGitHubToken $stackGitHubToken,
        private readonly GitHubClient $gitHubClient,
        private readonly SummarizePullRequestStatus $summarizePullRequestStatus,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Read a pull request's state, reviews and checks from GitHub and copy them onto every task
     * in the stack it is attached to. Tasks whose status changed get a `task_pull_requests` broadcast.
     * Nothing changes when the stack has no readable token or GitHub does not answer.
     */
    public function handle(int $stackId, string $owner, string $repo, int $number): void
    {
        $token = $this->stackGitHubToken->forStack($stackId);

        if ($token === null) {
            return;
        }

        $pullRequests = $this->attachedPullRequests($stackId, $owner, $repo, $number);

        if ($pullRequests->isEmpty()) {
            return;
        }

        $attributes = $this->fetchStatus($token, $owner, $repo, $number);

        if ($attributes === null) {
            return;
        }

        $changedTaskPublicIds = $pullRequests
            ->filter(fn (TaskPullRequest $pullRequest): bool => $pullRequest->last_synced_at === null
                || $pullRequest->fill($attributes)->isDirty(self::STATUS_COLUMNS))
            ->map(fn (TaskPullRequest $pullRequest): ?string => $pullRequest->task?->public_id)
            ->filter()
            ->unique();

        TaskPullRequest::query()
            ->whereKey($pullRequests->modelKeys())
            ->update([...$attributes, 'last_synced_at' => now()]);

        $this->broadcastChangedTasks($stackId, $changedTaskPublicIds->all());
    }

    /**
     * @param  array<int, string>  $taskPublicIds
     */
    private function broadcastChangedTasks(int $stackId, array $taskPublicIds): void
    {
        if ($taskPublicIds === []) {
            return;
        }

        $stackPublicId = Stack::query()->whereKey($stackId)->value('public_id');

        if (! is_string($stackPublicId)) {
            return;
        }

        foreach ($taskPublicIds as $taskPublicId) {
            $this->broadcastStackChange->handle($stackPublicId, 'task_pull_requests', $taskPublicId);
        }
    }

    /**
     * @return Collection<int, TaskPullRequest>
     */
    private function attachedPullRequests(int $stackId, string $owner, string $repo, int $number): Collection
    {
        return TaskPullRequest::query()
            ->forPullRequest($owner, $repo, $number)
            ->whereHas('task', fn (Builder $task) => $task
                ->withTrashed()
                ->whereHas('container', fn (Builder $container) => $container->withoutGlobalScopes()->where('stack_id', $stackId)))
            ->with(['task' => fn ($task) => $task->withTrashed()])
            ->get();
    }

    /**
     * Two rounds of parallel requests: the pull request and its reviews, then the head commit's
     * check runs and legacy statuses. A failed reviews or checks request is left out, so the
     * stored value stays.
     *
     * @return array<string, mixed>|null
     */
    private function fetchStatus(string $token, string $owner, string $repo, int $number): ?array
    {
        $base = '/repos/'.rawurlencode($owner).'/'.rawurlencode($repo);

        $first = $this->gitHubClient->getMany($token, [
            'pull' => ['path' => "{$base}/pulls/{$number}"],
            'reviews' => ['path' => "{$base}/pulls/{$number}/reviews", 'query' => ['per_page' => 100]],
        ]);

        $pull = $first['pull'];

        if ($pull === null) {
            return null;
        }

        $attributes = [
            'title' => is_string($pull['title'] ?? null) ? mb_substr($pull['title'], 0, 500) : null,
            'state' => $this->summarizePullRequestStatus->state($pull),
            'head_branch' => is_string($pull['head']['ref'] ?? null) ? $pull['head']['ref'] : null,
            'author_login' => is_string($pull['user']['login'] ?? null) ? $pull['user']['login'] : null,
        ];

        if ($first['reviews'] !== null) {
            $attributes['review_decision'] = $this->summarizePullRequestStatus->reviewDecision($pull, $first['reviews']);
        }

        $headSha = $pull['head']['sha'] ?? null;

        if (is_string($headSha) && $headSha !== '') {
            $commit = "{$base}/commits/".rawurlencode($headSha);

            $checks = $this->gitHubClient->getMany($token, [
                'check_runs' => ['path' => "{$commit}/check-runs", 'query' => ['per_page' => 100]],
                'status' => ['path' => "{$commit}/status"],
            ]);

            $checksState = $this->summarizePullRequestStatus->checksState($checks['check_runs'], $checks['status']);

            if ($checksState !== null) {
                $attributes['checks_state'] = $checksState;
            }
        }

        return $attributes;
    }
}
