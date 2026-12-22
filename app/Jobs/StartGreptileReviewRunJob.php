<?php

namespace App\Jobs;

use App\Actions\Greptile\FollowGreptileReviewRun;
use App\Actions\Greptile\StartGreptileReviewRun;
use App\Models\AiRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Starts a code review run queued for Greptile. If it fails, so does the run, so it never stays running. */
class StartGreptileReviewRunJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $runId,
    ) {
        $this->onQueue('ai');
    }

    public function handle(StartGreptileReviewRun $startGreptileReviewRun): void
    {
        $run = AiRun::withoutGlobalScopes()->find($this->runId);

        if ($run !== null) {
            $startGreptileReviewRun->handle($run);
        }
    }

    public function failed(): void
    {
        $attempt = app(StartGreptileReviewRun::class)->unfinishedAttempt($this->runId);

        if ($attempt !== null) {
            app(FollowGreptileReviewRun::class)->fail($attempt, 'greptile_error', 'kviqi hit an error starting the Greptile review. Start the agent again.');
        }
    }
}
