<?php

namespace App\Actions\Greptile;

use App\Actions\GitHub\Helpers\StackGitHubToken;
use App\Actions\Greptile\Helpers\FetchGreptilePullRequestReview;
use App\Actions\Greptile\Helpers\GreptileMinimumScore;
use App\Actions\Greptile\Helpers\StackGreptileKey;
use App\Actions\Greptile\Helpers\StartGreptileReview;
use App\Actions\Greptile\Helpers\StoreGreptileReview;
use App\Actions\PullRequest\Data\TaskPullRequestData;
use App\Actions\PullRequest\Helpers\QueuePullRequestRefresh;
use App\Actions\PullRequest\Helpers\ResolveTaskStackId;
use App\Enums\GreptileReviewStatus;
use App\Models\Task;
use App\Models\TaskPullRequest;
use Illuminate\Validation\ValidationException;

class RequestGreptileReview
{
    public function __construct(
        private readonly ResolveTaskStackId $resolveTaskStackId,
        private readonly StackGreptileKey $stackGreptileKey,
        private readonly GreptileMinimumScore $greptileMinimumScore,
        private readonly StackGitHubToken $stackGitHubToken,
        private readonly StartGreptileReview $startGreptileReview,
        private readonly FetchGreptilePullRequestReview $fetchGreptilePullRequestReview,
        private readonly StoreGreptileReview $storeGreptileReview,
        private readonly QueuePullRequestRefresh $queuePullRequestRefresh,
    ) {}

    /**
     * Ask Greptile to review a task's pull request again and post its review on the pull request.
     * The new review is stored on the task's pull request at once, and a refresh is queued so
     * other tasks with the same pull request show it too.
     *
     * @throws ValidationException when the stack has no Greptile key, Greptile is already
     *                             reviewing it (asked live), it was asked in the last ten minutes, or Greptile does not start a review
     */
    public function handle(Task $task, TaskPullRequest $pullRequest): TaskPullRequestData
    {
        $stackId = $this->resolveTaskStackId->handle($task);
        $apiKey = $this->stackGreptileKey->forStack($stackId);

        if ($apiKey === null) {
            $this->refuse('This stack has no Greptile key. Add one under Stack settings → GitHub.');
        }

        if ($this->isReviewing($apiKey, $pullRequest)) {
            if ($pullRequest->greptile_status !== GreptileReviewStatus::Reviewing) {
                $this->queuePullRequestRefresh->now($stackId, $pullRequest);
            }

            $this->refuse('Greptile is already reviewing this pull request.');
        }

        if (! $this->startGreptileReview->claimTurn($stackId, $pullRequest)) {
            $this->refuse('Greptile was asked to review this pull request less than '.intdiv(StartGreptileReview::COOLDOWN_SECONDS, 60).' minutes ago.');
        }

        $review = $this->startGreptileReview->handle($apiKey, $stackId, $pullRequest);

        if ($review === null) {
            $this->refuse("Greptile did not start a review. Check that it has access to {$pullRequest->owner}/{$pullRequest->repo} and that the pull request is open.");
        }

        $this->storeGreptileReview->handle($stackId, $task->public_id, $pullRequest, $review);

        return TaskPullRequestData::fromModel($pullRequest, $this->stackGitHubToken->forStack($stackId) !== null, $this->greptileMinimumScore->forStack($stackId));
    }

    /**
     * Whether Greptile is reviewing the pull request now, read live, since a review can start or
     * finish on GitHub after the last refresh. When Greptile does not answer, the stored status
     * decides.
     */
    private function isReviewing(string $apiKey, TaskPullRequest $pullRequest): bool
    {
        $review = $this->fetchGreptilePullRequestReview->handle($apiKey, $pullRequest->owner, $pullRequest->repo, $pullRequest->number);

        $status = $review === null ? $pullRequest->greptile_status : $review['greptile_status'];

        return $status === GreptileReviewStatus::Reviewing;
    }

    /**
     * @throws ValidationException
     */
    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['pull_request' => [$message]]);
    }
}
