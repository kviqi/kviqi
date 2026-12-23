<?php

namespace App\Actions\Greptile;

use App\Actions\AgentRuntime\Helpers\ReportHostedAttempt;
use App\Actions\Greptile\Helpers\DescribeGreptileReview;
use App\Actions\Greptile\Helpers\GreptileClient;
use App\Actions\Greptile\Helpers\GreptileMinimumScore;
use App\Actions\Greptile\Helpers\StackGreptileKey;
use App\Actions\Greptile\Helpers\StoreGreptileReview;
use App\Enums\GreptileReviewStatus;
use App\Jobs\FollowGreptileReviewRunJob;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRuntime;
use App\Models\Task;

/**
 * Looks at Greptile's review for a code review run and, once it ends, reports it as a runtime
 * would: a completed review becomes the run's review, with a verdict line kviqi reads
 * (`ReadReviewVerdict`), and a failed or skipped one fails the run with Greptile's reason. The
 * review is stored on the pull request too. Until then it looks again every 30 seconds, as
 * Greptile asks, and gives up after `MAX_MINUTES`.
 */
class FollowGreptileReviewRun
{
    /** How often to look at a running review, as Greptile's API asks. */
    public const int CHECK_SECONDS = 30;

    /** How long a review may take before kviqi stops waiting for it. */
    public const int MAX_MINUTES = 30;

    /** Greptile's answers that mean the key or the review is wrong, not that Greptile is busy. */
    private const array REFUSING_STATUSES = [401, 403, 404];

    public function __construct(
        private readonly GreptileClient $greptileClient,
        private readonly StackGreptileKey $stackGreptileKey,
        private readonly DescribeGreptileReview $describeGreptileReview,
        private readonly GreptileMinimumScore $greptileMinimumScore,
        private readonly StoreGreptileReview $storeGreptileReview,
        private readonly ReportHostedAttempt $report,
    ) {}

    public function handle(AiRunAttempt $attempt): void
    {
        if ($attempt->provider_run_id === null || $attempt->finished_at !== null) {
            return;
        }

        if (self::hasTimedOut($attempt)) {
            $this->fail($attempt, 'greptile_timed_out', 'Greptile took longer than '.self::MAX_MINUTES.' minutes, so kviqi stopped waiting. Its review may still appear on the pull request.');

            return;
        }

        $apiKey = $this->stackGreptileKey->forStack($attempt->stack_id);

        if ($apiKey === null) {
            $this->fail($attempt, 'greptile_key_missing', 'The stack\'s Greptile key was removed during the review.');

            return;
        }

        $review = $this->greptileClient->get($apiKey, '/v1/code-reviews/'.rawurlencode($attempt->provider_run_id));

        if ($review === null && in_array($this->greptileClient->lastStatus, self::REFUSING_STATUSES, true)) {
            $this->fail($attempt, 'greptile_refused', "Greptile refused to show the review (HTTP {$this->greptileClient->lastStatus}). Check the stack's Greptile key.");

            return;
        }

        $status = GreptileReviewStatus::fromGreptile($review['status'] ?? null);

        if ($review === null || $status === null || $status === GreptileReviewStatus::Reviewing) {
            FollowGreptileReviewRunJob::dispatch($attempt->id)->delay(now()->addSeconds(self::CHECK_SECONDS));

            return;
        }

        $this->storeReview($attempt, $review);

        if ($status === GreptileReviewStatus::Completed) {
            $runtime = AiRuntime::withoutGlobalScopes()->find($attempt->runtime_id);

            if ($runtime !== null) {
                $this->report->succeeded($runtime, $attempt, $this->describeGreptileReview->handle($review, $this->greptileMinimumScore->forStack($attempt->stack_id)));
            }

            return;
        }

        $this->fail($attempt, 'greptile_'.$status->value, $this->endedMessage($review, $status));
    }

    /** Whether the attempt began more than `MAX_MINUTES` ago, waiting for its turn included. */
    public static function hasTimedOut(AiRunAttempt $attempt): bool
    {
        return $attempt->started_at?->lt(now()->subMinutes(self::MAX_MINUTES)) ?? false;
    }

    /**
     * Fail the attempt unless it already ended, as when kviqi can't go on following its review.
     */
    public function fail(AiRunAttempt $attempt, string $errorCode, string $message): void
    {
        $runtime = AiRuntime::withoutGlobalScopes()->find($attempt->runtime_id);

        if ($runtime !== null && $attempt->finished_at === null) {
            $this->report->failed($runtime, $attempt, $errorCode, $message);
        }
    }

    /**
     * Store Greptile's review on the task's pull request, so the task shows its new score and findings.
     *
     * @param  array<array-key, mixed>  $review
     */
    private function storeReview(AiRunAttempt $attempt, array $review): void
    {
        $run = AiRun::withoutGlobalScopes()->find($attempt->run_id);
        $pullRequest = $run?->pullRequest();

        if ($pullRequest !== null) {
            $taskPublicId = Task::withoutGlobalScopes()->whereKey($run->task_id)->value('public_id');
            $this->storeGreptileReview->handle($attempt->stack_id, (string) $taskPublicId, $pullRequest, $review);
        }
    }

    /**
     * "Greptile skipped the review: too many files."
     *
     * @param  array<array-key, mixed>  $review
     */
    private function endedMessage(array $review, GreptileReviewStatus $status): string
    {
        $reason = $review[$status === GreptileReviewStatus::Skipped ? 'skipReason' : 'failureReason'] ?? null;

        if (! is_string($reason) || $reason === '') {
            return "Greptile {$status->value} the review.";
        }

        return "Greptile {$status->value} the review: ".strtolower(str_replace('_', ' ', $reason)).'.';
    }
}
