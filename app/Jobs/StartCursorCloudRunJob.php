<?php

namespace App\Jobs;

use App\Actions\CursorCloud\StartCursorCloudRun;
use App\Models\AiRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Starts a run queued for Cursor Cloud. */
class StartCursorCloudRunJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $runId,
    ) {
        $this->onQueue('ai');
    }

    public function handle(StartCursorCloudRun $startCursorCloudRun): void
    {
        $run = AiRun::withoutGlobalScopes()->find($this->runId);

        if ($run !== null) {
            $startCursorCloudRun->handle($run);
        }
    }
}
