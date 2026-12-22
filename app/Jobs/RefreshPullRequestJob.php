<?php

namespace App\Jobs;

use App\Actions\PullRequest\RefreshPullRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Copies a pull request's status from GitHub, and Greptile's newest review of it, onto every task
 * in the stack it is attached to.
 * The token and key are read when the job runs, so they never go into the queue payload.
 */
#[Tries(1)]
#[Timeout(30)]
class RefreshPullRequestJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $stackId,
        public readonly string $owner,
        public readonly string $repo,
        public readonly int $number,
    ) {
        $this->onQueue('ai');
    }

    public function handle(RefreshPullRequest $refreshPullRequest): void
    {
        $refreshPullRequest->handle($this->stackId, $this->owner, $this->repo, $this->number);
    }

    /**
     * A failed refresh leaves the stored status as it was; the next look at the task tries again.
     */
    public function failed(?Throwable $exception): void
    {
        Log::warning('Refreshing a pull request from GitHub failed.', [
            'stack_id' => $this->stackId,
            'pull_request' => "{$this->owner}/{$this->repo}#{$this->number}",
            'message' => $exception?->getMessage(),
        ]);
    }
}
