<?php

namespace App\Actions\CursorCloud;

use App\Actions\AgentRuntime\Helpers\ReportHostedAttempt;
use App\Actions\CursorCloud\Helpers\CursorCloudClient;
use App\Jobs\FollowCursorCloudRunJob;
use App\Models\AiRunAttempt;
use App\Models\AiRuntime;

/**
 * Looks at a run on Cursor Cloud and, once it ends, reports it as a runtime would: Cursor's
 * summary as the result and the pull request it opened, or why it failed. Until then it looks
 * again later, less often the longer the run takes. A run cancelled in kviqi is cancelled at
 * Cursor too, and one that takes too long is stopped.
 */
class FollowCursorCloudRun
{
    /** How soon to look at a run Cursor just started. */
    public const int FIRST_CHECK_SECONDS = 20;

    /** How long a run may take before kviqi stops it. */
    public const int MAX_MINUTES = 180;

    private const array ACTIVE = ['CREATING', 'RUNNING', 'WAITING_FOR_BACKGROUND_WORK'];

    public function __construct(
        private readonly CursorCloudClient $cursor,
        private readonly ReportHostedAttempt $report,
    ) {}

    public function handle(AiRunAttempt $attempt): void
    {
        $runtime = AiRuntime::withoutGlobalScopes()->find($attempt->runtime_id);
        if ($runtime === null || $runtime->provider_key === null || $attempt->provider_agent_id === null || $attempt->provider_run_id === null) {
            return;
        }

        $key = $runtime->provider_key;

        if ($attempt->finished_at !== null) {
            $this->cursor->cancelRun($key, $attempt->provider_agent_id, $attempt->provider_run_id);

            return;
        }

        if ($attempt->started_at?->lt(now()->subMinutes(self::MAX_MINUTES))) {
            $this->cursor->cancelRun($key, $attempt->provider_agent_id, $attempt->provider_run_id);
            $this->report->failed($runtime, $attempt, 'cursor_timed_out', 'Cursor took longer than '.self::MAX_MINUTES.' minutes, so kviqi stopped it.');

            return;
        }

        $run = $this->cursor->run($key, $attempt->provider_agent_id, $attempt->provider_run_id);
        $status = is_string($run['status'] ?? null) ? $run['status'] : null;

        if ($status === null || in_array($status, self::ACTIVE, true)) {
            FollowCursorCloudRunJob::dispatch($attempt->id)->delay(now()->addSeconds($this->nextCheckSeconds($attempt)));

            return;
        }

        if ($status === 'FINISHED') {
            $this->report->succeeded($runtime, $attempt, is_string($run['result'] ?? null) ? $run['result'] : null, $this->pullRequestUrl($run));

            return;
        }

        $this->report->failed($runtime, $attempt, 'cursor_'.strtolower($status), "Cursor's run ended as ".strtolower($status).'.');
    }

    /**
     * Every 30 seconds for the first five minutes, then every minute, then every two after 20
     * minutes: most runs end quickly, and a long one needn't be looked at so often.
     */
    private function nextCheckSeconds(AiRunAttempt $attempt): int
    {
        $minutes = $attempt->started_at?->diffInMinutes(now()) ?? 0;

        return match (true) {
            $minutes < 5 => 30,
            $minutes < 20 => 60,
            default => 120,
        };
    }

    /**
     * The pull request Cursor opened or worked in, if any.
     *
     * @param  array<array-key, mixed>|null  $run
     */
    private function pullRequestUrl(?array $run): ?string
    {
        foreach ($run['git']['branches'] ?? [] as $branch) {
            if (is_array($branch) && is_string($branch['prUrl'] ?? null)) {
                return $branch['prUrl'];
            }
        }

        return null;
    }
}
