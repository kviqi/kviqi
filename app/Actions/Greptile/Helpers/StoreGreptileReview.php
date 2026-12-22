<?php

namespace App\Actions\Greptile\Helpers;

use App\Actions\PullRequest\Helpers\QueuePullRequestRefresh;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\TaskPullRequest;

class StoreGreptileReview
{
    public function __construct(
        private readonly FetchGreptilePullRequestReview $fetchGreptilePullRequestReview,
        private readonly BroadcastStackChange $broadcastStackChange,
        private readonly QueuePullRequestRefresh $queuePullRequestRefresh,
    ) {}

    /**
     * Store one of Greptile's Review objects on a task's pull request, tell the task's viewers,
     * and queue a refresh so other tasks with the same pull request show it too.
     *
     * @param  array<array-key, mixed>  $review
     */
    public function handle(int $stackId, string $taskPublicId, TaskPullRequest $pullRequest, array $review): void
    {
        $pullRequest->update([
            ...$this->fetchGreptilePullRequestReview->columnsForReview($review),
            'greptile_synced_at' => now(),
        ]);

        $this->broadcastStackChange->forStackId($stackId, 'task_pull_requests', $taskPublicId);
        $this->queuePullRequestRefresh->now($stackId, $pullRequest);
    }
}
