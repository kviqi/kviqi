<?php

namespace App\Actions\PullRequest;

use App\Actions\GitHub\Helpers\GitHubClient;
use App\Actions\GitHub\Helpers\StackGitHubToken;
use App\Actions\Greptile\Helpers\FetchGreptilePullRequestReview;
use App\Actions\Greptile\Helpers\StackGreptileKey;
use App\Actions\PullRequest\Helpers\FetchCommitChecks;
use App\Actions\PullRequest\Helpers\SummarizePullRequestStatus;
use App\Actions\Realtime\BroadcastStackChange;
use App\Enums\PullRequestChecksState;
use App\Models\Stack;
use App\Models\TaskPullRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class RefreshPullRequest
{
    /** @var list<string> */
    private const array STATUS_COLUMNS = [
        'title', 'state', 'review_decision', 'checks_state', 'checks', 'head_branch', 'author_login',
        'greptile_review_id', 'greptile_status', 'greptile_skip_reason', 'greptile_failure_reason',
        'greptile_confidence_score', 'greptile_risk_level', 'greptile_findings_count', 'greptile_blocking_findings_count',
    ];

    public function __construct(
        private readonly StackGitHubToken $stackGitHubToken,
        private readonly StackGreptileKey $stackGreptileKey,
        private readonly GitHubClient $gitHubClient,
        private readonly FetchCommitChecks $fetchCommitChecks,
        private readonly FetchGreptilePullRequestReview $fetchGreptilePullRequestReview,
        private readonly SummarizePullRequestStatus $summarizePullRequestStatus,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Read a pull request's state, reviews and checks from GitHub when the stack has a GitHub
     * token, and Greptile's newest review of it when the stack has a Greptile key, and copy them
     * onto every task in the stack it is attached to. Tasks whose status changed get a
     * `task_pull_requests` broadcast. A source that is not set up or does not answer changes nothing.
     *
     * @return PullRequestChecksState what GitHub says about the checks right now: pending when it
     *                                shows no failed one and kviqi couldn't read them all
     */
    public function handle(int $stackId, string $owner, string $repo, int $number): PullRequestChecksState
    {
        $token = $this->stackGitHubToken->forStack($stackId);
        $greptileKey = $this->stackGreptileKey->forStack($stackId);

        if ($token === null && $greptileKey === null) {
            return PullRequestChecksState::Pending;
        }

        $pullRequests = $this->attachedPullRequests($stackId, $owner, $repo, $number);

        if ($pullRequests->isEmpty()) {
            return PullRequestChecksState::Pending;
        }

        $attributes = [];
        $syncTimes = [];

        $gitHubStatus = $token === null ? null : $this->fetchStatus($token, $owner, $repo, $number);

        if ($gitHubStatus !== null) {
            $attributes = $gitHubStatus['attributes'];
            $syncTimes['last_synced_at'] = now();
        }

        $greptileReview = $greptileKey === null ? null : $this->fetchGreptilePullRequestReview->handle($greptileKey, $owner, $repo, $number);

        if ($greptileReview !== null) {
            $attributes = [...$attributes, ...$greptileReview];
            $syncTimes['greptile_synced_at'] = now();
        }

        if ($syncTimes === []) {
            return PullRequestChecksState::Pending;
        }

        $changedTaskPublicIds = $pullRequests
            ->filter(fn (TaskPullRequest $pullRequest): bool => $this->isFirstSync($pullRequest, $syncTimes)
                || $pullRequest->fill($attributes)->isDirty(self::STATUS_COLUMNS))
            ->map(fn (TaskPullRequest $pullRequest): ?string => $pullRequest->task?->public_id)
            ->filter()
            ->unique();

        TaskPullRequest::query()
            ->whereKey($pullRequests->modelKeys())
            ->update([...$attributes, ...$syncTimes]);

        $this->broadcastChangedTasks($stackId, $changedTaskPublicIds->all());

        $checksState = $gitHubStatus['attributes']['checks_state'] ?? PullRequestChecksState::Pending;

        return $checksState === PullRequestChecksState::Failure || ($gitHubStatus['checks_are_complete'] ?? false)
            ? $checksState
            : PullRequestChecksState::Pending;
    }

    /**
     * Whether a source read this time had never been read for the pull request before.
     *
     * @param  array<string, mixed>  $syncTimes
     */
    private function isFirstSync(TaskPullRequest $pullRequest, array $syncTimes): bool
    {
        foreach (array_keys($syncTimes) as $column) {
            if ($pullRequest->getAttribute($column) === null) {
                return true;
            }
        }

        return false;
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
     * Rounds of parallel requests: the pull request and its reviews, then the head commit's
     * checks. A failed reviews or checks request is left out, so the stored value stays.
     *
     * @return array{attributes: array<string, mixed>, checks_are_complete: bool}|null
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
        $checksAreComplete = false;

        if (is_string($headSha) && $headSha !== '') {
            $checks = $this->fetchCommitChecks->handle($token, $base, $headSha);
            $checksAreComplete = $checks['is_complete'];

            $checksState = $this->summarizePullRequestStatus->checksState($checks['check_runs'], $checks['status']);

            if ($checksState !== null) {
                $attributes['checks_state'] = $checksState;
                $attributes['checks'] = $this->summarizePullRequestStatus->checks($checks['check_runs'], $checks['status']);
            }
        }

        return ['attributes' => $attributes, 'checks_are_complete' => $checksAreComplete];
    }
}
