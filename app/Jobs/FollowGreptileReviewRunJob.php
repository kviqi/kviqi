<?php

namespace App\Jobs;

use App\Actions\Greptile\FollowGreptileReviewRun;
use App\Models\AiRunAttempt;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Looks at Greptile's review for a code review run, and again later until it ends. If it fails, so does the run. */
class FollowGreptileReviewRunJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $attemptId,
    ) {
        $this->onQueue('ai');
    }

    public function handle(FollowGreptileReviewRun $followGreptileReviewRun): void
    {
        $attempt = AiRunAttempt::withoutGlobalScopes()->find($this->attemptId);

        if ($attempt !== null) {
            $followGreptileReviewRun->handle($attempt);
        }
    }

    public function failed(): void
    {
        $attempt = AiRunAttempt::withoutGlobalScopes()->find($this->attemptId);

        if ($attempt !== null) {
            app(FollowGreptileReviewRun::class)->fail($attempt, 'greptile_error', 'kviqi hit an error following the Greptile review. Its review may still appear on the pull request.');
        }
    }
}
