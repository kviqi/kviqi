<?php

namespace App\Actions\Greptile;

use App\Actions\AgentRuntime\Helpers\ReportHostedAttempt;
use App\Actions\AgentRuntime\SyncRuntime;
use App\Actions\Greptile\Helpers\FetchGreptilePullRequestReview;
use App\Actions\Greptile\Helpers\StackGreptileKey;
use App\Actions\Greptile\Helpers\StartGreptileReview;
use App\Actions\Greptile\Helpers\StoreGreptileReview;
use App\Enums\GreptileReviewStatus;
use App\Enums\RuntimeKind;
use App\Jobs\FollowGreptileReviewRunJob;
use App\Jobs\StartGreptileReviewRunJob;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRuntime;
use App\Models\Task;
use App\Models\TaskPullRequest;

/**
 * Starts a code review run queued for Greptile: claims it as a runtime would, then follows the
 * review Greptile is running on the pull request, or starts one with the stack's Greptile key. It
 * waits for its turn when Greptile was asked in the last ten minutes, since a review that already
 * finished may be of older commits. Safe to run again on a run it claimed before.
 */
class StartGreptileReviewRun
{
    /** The tool a Greptile runtime offers its agents. */
    public const string TOOL = 'greptile';

    /** How often a run waiting for its turn with Greptile looks again. */
    public const int WAIT_SECONDS = 30;

    public function __construct(
        private readonly SyncRuntime $syncRuntime,
        private readonly StackGreptileKey $stackGreptileKey,
        private readonly FetchGreptilePullRequestReview $fetchGreptilePullRequestReview,
        private readonly StartGreptileReview $startGreptileReview,
        private readonly StoreGreptileReview $storeGreptileReview,
        private readonly ReportHostedAttempt $report,
    ) {}

    public function handle(AiRun $run): void
    {
        $runtime = AiRuntime::withoutGlobalScopes()->find($run->runtime_id);

        if ($runtime?->kind !== RuntimeKind::Greptile) {
            return;
        }

        $isNewlyClaimed = $this->syncRuntime->claimRun($runtime, $run) !== null;
        $attempt = $this->unfinishedAttempt($run->id);

        if ($attempt === null) {
            return;
        }

        if ($isNewlyClaimed) {
            $this->report->events($runtime, $attempt, [['run.started', ['tool' => self::TOOL]]]);
        }

        if ($attempt->provider_run_id !== null) {
            $this->follow($attempt);

            return;
        }

        $apiKey = $this->stackGreptileKey->forStack($run->stack_id);
        $pullRequest = $this->pullRequest($run);

        $refusal = match (true) {
            $runtime->revoked_at !== null => ['greptile_removed', 'The stack\'s Greptile runtime was removed. A stack admin brings it back by saving the Greptile key again.'],
            $apiKey === null => ['greptile_key_missing', 'This stack has no Greptile key. A stack admin adds one under Stack settings → GitHub.'],
            FollowGreptileReviewRun::hasTimedOut($attempt) => ['greptile_timed_out', 'Greptile was busy with other reviews of this pull request for '.FollowGreptileReviewRun::MAX_MINUTES.' minutes, so kviqi stopped waiting.'],
            $pullRequest === null => ['pull_request_missing', 'Greptile reviews pull requests, and this task has no open pull request on a linked repository.'],
            default => null,
        };

        if ($refusal !== null) {
            $this->report->failed($runtime, $attempt, ...$refusal);

            return;
        }

        $reviewId = $this->runningReviewId($apiKey, $pullRequest);

        if ($reviewId === null) {
            if (! $this->startGreptileReview->claimTurn($run->stack_id, $pullRequest)) {
                StartGreptileReviewRunJob::dispatch($run->id)->delay(now()->addSeconds(self::WAIT_SECONDS));

                return;
            }

            $reviewId = $this->startedReviewId($apiKey, $run, $pullRequest);
        }

        if ($reviewId === null) {
            $this->report->failed($runtime, $attempt, 'greptile_failed', "Greptile did not start a review. Check that it has access to {$pullRequest->owner}/{$pullRequest->repo} and that the pull request is open.");

            return;
        }

        $attempt->update(['provider_run_id' => $reviewId]);
        $this->report->events($runtime, $attempt, [
            ['run.external_link', ['label' => 'Reviewing with Greptile', 'url' => $pullRequest->url]],
        ]);

        $this->follow($attempt);
    }

    /**
     * The task's pull request the run reviews, as kviqi picked it when the run was queued.
     */
    public function pullRequest(AiRun $run): ?TaskPullRequest
    {
        if ($run->task_id === null || $run->pull_request_url === null) {
            return null;
        }

        return TaskPullRequest::query()->where('task_id', $run->task_id)->where('url', $run->pull_request_url)->first();
    }

    /**
     * The attempt a job claimed for the run and did not finish. Null when the run ended.
     */
    public function unfinishedAttempt(int $runId): ?AiRunAttempt
    {
        return AiRunAttempt::withoutGlobalScopes()->where('run_id', $runId)->whereNull('finished_at')->latest('id')->first();
    }

    private function follow(AiRunAttempt $attempt): void
    {
        FollowGreptileReviewRunJob::dispatch($attempt->id)->delay(now()->addSeconds(FollowGreptileReviewRun::CHECK_SECONDS));
    }

    /**
     * The id of the review Greptile is running on the pull request, if any. Its newest review is
     * stored on the pull request either way.
     */
    private function runningReviewId(string $apiKey, TaskPullRequest $pullRequest): ?string
    {
        $newest = $this->fetchGreptilePullRequestReview->handle($apiKey, $pullRequest->owner, $pullRequest->repo, $pullRequest->number);

        if ($newest === null) {
            return null;
        }

        $pullRequest->update([...$newest, 'greptile_synced_at' => now()]);

        return $newest['greptile_status'] === GreptileReviewStatus::Reviewing ? $newest['greptile_review_id'] : null;
    }

    /**
     * Start a review with the agent's instructions, store it on the pull request and return its
     * id, or null when Greptile doesn't start one.
     */
    private function startedReviewId(string $apiKey, AiRun $run, TaskPullRequest $pullRequest): ?string
    {
        $review = $this->startGreptileReview->handle($apiKey, $run->stack_id, $pullRequest, $run->agent_snapshot['instructions'] ?? '');
        $reviewId = $review['id'] ?? null;

        if ($review === null || ! is_string($reviewId) || $reviewId === '') {
            return null;
        }

        $taskPublicId = Task::withoutGlobalScopes()->whereKey($run->task_id)->value('public_id');
        $this->storeGreptileReview->handle($run->stack_id, (string) $taskPublicId, $pullRequest, $review);

        return $reviewId;
    }
}
