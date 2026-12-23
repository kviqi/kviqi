<?php

namespace App\Jobs;

use App\Actions\AgentRun\SettleApprovedReview;
use App\Models\AiRun;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Moves a task by its pull request's checks after a code review approved it, looking again later while they run. */
#[Tries(1)]
#[Timeout(45)]
class SettleApprovedReviewJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $runId,
        public readonly int $statusId,
        public readonly CarbonInterface $waitUntil,
    ) {
        $this->onQueue('ai');
    }

    public function handle(SettleApprovedReview $settleApprovedReview): void
    {
        $run = AiRun::query()->withoutGlobalScope('stack')->with(['agent.user', 'requester'])->find($this->runId);

        if ($run !== null) {
            $settleApprovedReview->handle($run, $this->statusId, $this->waitUntil);
        }
    }

    /**
     * The task stays in the lane it was approved in, for a person to move.
     */
    public function failed(?Throwable $exception): void
    {
        Log::warning('Moving an approved task by its pull request\'s checks failed.', [
            'run_id' => $this->runId,
            'message' => $exception?->getMessage(),
        ]);
    }
}
