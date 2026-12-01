<?php

namespace App\Actions\CursorCloud;

use App\Actions\AgentRuntime\Data\RunManifestData;
use App\Actions\AgentRuntime\Helpers\BuildHostedRunPrompt;
use App\Actions\AgentRuntime\Helpers\ReportHostedAttempt;
use App\Actions\AgentRuntime\SyncRuntime;
use App\Actions\CursorCloud\Helpers\CursorCloudClient;
use App\Actions\PullRequest\Helpers\ResolveReviewPullRequest;
use App\Enums\RuntimeKind;
use App\Jobs\FollowCursorCloudRunJob;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRuntime;
use App\Models\Task;

/**
 * Starts a queued run on Cursor Cloud: claims it as a runtime would, starts a Cursor cloud agent
 * on the task's repository with the person's Cursor API key, and follows it from there. A task
 * that already has an open pull request is worked on in that pull request's branch.
 */
class StartCursorCloudRun
{
    public function __construct(
        private readonly SyncRuntime $syncRuntime,
        private readonly CursorCloudClient $cursor,
        private readonly BuildHostedRunPrompt $buildPrompt,
        private readonly ResolveReviewPullRequest $resolvePullRequest,
        private readonly ReportHostedAttempt $report,
    ) {}

    public function handle(AiRun $run): void
    {
        $runtime = AiRuntime::withoutGlobalScopes()->find($run->runtime_id);
        if ($runtime?->kind !== RuntimeKind::CursorCloud || $runtime->provider_key === null) {
            return;
        }

        $manifest = $this->syncRuntime->claimRun($runtime, $run);
        if ($manifest === null) {
            return;
        }

        $attempt = AiRunAttempt::withoutGlobalScopes()->where('public_id', $manifest->attempt)->firstOrFail();
        $repository = $manifest->context['repository'] ?? null;

        if (! is_string($repository['clone_url'] ?? null)) {
            $this->report->failed($runtime, $attempt, 'repository_missing', 'Cursor Cloud works on a repository. Link one to the project in its settings.');

            return;
        }

        $task = $run->task_id === null ? null : Task::withoutGlobalScopes()->find($run->task_id);
        $pullRequestUrl = $task === null ? null : $this->resolvePullRequest->handle($task, $run->stack_id)?->url;

        $started = $this->cursor->startAgent($runtime->provider_key, $this->request($manifest, $repository, $pullRequestUrl));
        $agentId = $started['agent']['id'] ?? null;
        $runId = $started['run']['id'] ?? null;

        if (! is_string($agentId) || ! is_string($runId)) {
            $this->report->failed($runtime, $attempt, 'cursor_failed', $this->cursor->lastError ?? 'Cursor did not start the agent.');

            return;
        }

        $attempt->update(['provider_agent_id' => $agentId, 'provider_run_id' => $runId]);
        $this->report->events($runtime, $attempt, [
            ['run.started', ['tool' => AddCursorCloud::TOOL]],
            ['run.external_link', ['label' => 'Working on Cursor Cloud', 'url' => $started['agent']['url'] ?? null]],
        ]);

        FollowCursorCloudRunJob::dispatch($attempt->id)->delay(now()->addSeconds(FollowCursorCloudRun::FIRST_CHECK_SECONDS));
    }

    /**
     * What Cursor is asked to start: an agent on the open pull request's branch, or on a new
     * branch from the default one, which it opens a pull request for.
     *
     * @param  array<string, mixed>  $repository
     * @return array<string, mixed>
     */
    private function request(RunManifestData $manifest, array $repository, ?string $pullRequestUrl): array
    {
        $repo = $pullRequestUrl !== null
            ? ['url' => $repository['clone_url'], 'prUrl' => $pullRequestUrl]
            : array_filter(['url' => $repository['clone_url'], 'startingRef' => $repository['default_branch'] ?? null]);

        $body = [
            'prompt' => ['text' => $this->buildPrompt->forCoding($manifest)],
            'repos' => [$repo],
            'workOnCurrentBranch' => $pullRequestUrl !== null,
            'autoCreatePR' => $pullRequestUrl === null,
            'name' => mb_substr((string) ($manifest->context['task']['title'] ?? $manifest->prompt), 0, 100),
        ];

        if (filled($manifest->agent['model'] ?? null)) {
            $body['model'] = ['id' => $manifest->agent['model']];
        }

        if ($manifest->gateway !== null) {
            $body['mcpServers'] = [[
                'name' => 'kviqi',
                'type' => 'http',
                'url' => url($manifest->gateway->path),
                'headers' => ['Authorization' => 'Bearer '.$manifest->gateway->token],
            ]];
        }

        return $body;
    }
}
