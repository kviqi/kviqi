<?php

namespace App\Actions\PullRequest\Helpers;

use App\Jobs\RefreshPullRequestJob;
use App\Models\TaskPullRequest;
use Illuminate\Support\Facades\Cache;

class QueuePullRequestRefresh
{
    /** GitHub is asked about a pull request at most once a minute per stack. */
    public const int REFRESH_INTERVAL_SECONDS = 60;

    /**
     * Queue a refresh when the status is over a minute old and no refresh of the same pull
     * request was queued in the stack in the last minute.
     */
    public function ifStale(int $stackId, TaskPullRequest $pullRequest): void
    {
        $isFresh = $pullRequest->last_synced_at !== null
            && $pullRequest->last_synced_at->gt(now()->subSeconds(self::REFRESH_INTERVAL_SECONDS));

        if ($isFresh || ! Cache::add($this->key($stackId, $pullRequest), true, self::REFRESH_INTERVAL_SECONDS)) {
            return;
        }

        $this->dispatch($stackId, $pullRequest);
    }

    /**
     * Queue a refresh now, for a pull request that was just attached.
     */
    public function now(int $stackId, TaskPullRequest $pullRequest): void
    {
        Cache::put($this->key($stackId, $pullRequest), true, self::REFRESH_INTERVAL_SECONDS);

        $this->dispatch($stackId, $pullRequest);
    }

    private function dispatch(int $stackId, TaskPullRequest $pullRequest): void
    {
        RefreshPullRequestJob::dispatch($stackId, $pullRequest->owner, $pullRequest->repo, $pullRequest->number);
    }

    /**
     * One key per pull request in a stack, however many tasks it is attached to.
     */
    private function key(int $stackId, TaskPullRequest $pullRequest): string
    {
        return 'github-pull-request-refresh:'.$stackId.':'.mb_strtolower("{$pullRequest->owner}/{$pullRequest->repo}").'#'.$pullRequest->number;
    }
}
