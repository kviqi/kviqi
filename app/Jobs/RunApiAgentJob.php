<?php

namespace App\Jobs;

use App\Actions\ApiRuntime\Helpers\ApiRunLimits;
use App\Actions\ApiRuntime\RunApiAgent;
use App\Models\AiRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;

/**
 * Runs a run queued for an API machine, on kviqi's server (`RunApiAgent`). It is tried once: a
 * second try would call the agent's tools again.
 */
#[Tries(1)]
#[Timeout(self::TIMEOUT_SECONDS)]
class RunApiAgentJob implements ShouldQueue
{
    use Queueable;

    /**
     * Longer than a run may last, so a run stopped at its own limit can still report.
     */
    public const int TIMEOUT_SECONDS = ApiRunLimits::MAX_SECONDS + 120;

    /**
     * Longer than the job may run, so the queue never hands a running one to another worker;
     * the `agents` connection in `config/queue.php` uses it.
     */
    public const int RETRY_AFTER_SECONDS = self::TIMEOUT_SECONDS + 60;

    public function __construct(
        public readonly int $runId,
    ) {
        $this->onConnection(config('queue.agents_connection'));
        $this->onQueue('agents');
    }

    public function handle(RunApiAgent $runApiAgent): void
    {
        $run = AiRun::withoutGlobalScopes()->find($this->runId);

        if ($run !== null) {
            $runApiAgent->handle($run);
        }
    }
}
