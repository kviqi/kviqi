<?php

namespace App\Jobs;

use App\Actions\CursorCloud\FollowCursorCloudRun;
use App\Models\AiRunAttempt;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Looks at a run on Cursor Cloud, and again later until it ends. */
class FollowCursorCloudRunJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $attemptId,
    ) {
        $this->onQueue('ai');
    }

    public function handle(FollowCursorCloudRun $followCursorCloudRun): void
    {
        $attempt = AiRunAttempt::withoutGlobalScopes()->find($this->attemptId);

        if ($attempt !== null) {
            $followCursorCloudRun->handle($attempt);
        }
    }
}
