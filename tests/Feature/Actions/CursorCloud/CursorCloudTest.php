<?php

use App\Actions\Agent\CreateAgent;
use App\Actions\Agent\Data\CreateAgentData;
use App\Actions\CursorCloud\AddCursorCloud;
use App\Actions\CursorCloud\Data\AddCursorCloudData;
use App\Actions\CursorCloud\FollowCursorCloudRun;
use App\Actions\CursorCloud\StartCursorCloudRun;
use App\Enums\AgentKind;
use App\Enums\AgentRunStatus;
use App\Enums\PullRequestState;
use App\Enums\RuntimeKind;
use App\Jobs\FollowCursorCloudRunJob;
use App\Jobs\StartCursorCloudRunJob;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\TaskPullRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/**
 * `codingAgentFixture()`'s coding agent moved to the person's Cursor Cloud, with Cursor's API faked.
 *
 * @param  array<string, mixed>  $responses  more fakes, ahead of the key check
 * @return array<string, mixed>
 */
function cursorFixture(array $responses = []): array
{
    Queue::fake();
    Http::fake([...$responses, 'api.cursor.com/v1/me' => Http::response(['apiKeyName' => 'kviqi', 'userEmail' => 'me@example.com'])]);
    $fixture = codingAgentFixture();
    $fixture['cursor'] = app(AddCursorCloud::class)->handle($fixture['user'], AddCursorCloudData::from(['api_key' => 'crsr_test']));
    $fixture['agent']->update(['runtime_id' => $fixture['cursor']->id, 'tool' => AddCursorCloud::TOOL]);

    return $fixture;
}

/**
 * Queues a run of the fixture's agent and starts it on Cursor Cloud.
 *
 * @param  array<string, mixed>  $fixture
 */
function startOnCursor(array $fixture): AiRun
{
    $run = startCodingRun($fixture);
    app(StartCursorCloudRun::class)->handle($run);

    return $run->fresh();
}

/**
 * @return array<string, mixed>
 */
function cursorStarted(): array
{
    return [
        'api.cursor.com/v1/agents' => Http::response([
            'agent' => ['id' => 'bc-1', 'url' => 'https://cursor.com/agents/bc-1'],
            'run' => ['id' => 'run-1', 'status' => 'CREATING'],
        ], 201),
    ];
}

describe('adding Cursor Cloud', function (): void {
    it('adds a runtime kviqi works for, with the key encrypted and the Cursor Cloud tool', function (): void {
        $fixture = cursorFixture();
        $cursor = $fixture['cursor'];

        expect($cursor->kind)->toBe(RuntimeKind::CursorCloud)
            ->and($cursor->name)->toBe('Cursor Cloud (me@example.com)')
            ->and($cursor->provider_key)->toBe('crsr_test')
            ->and($cursor->token_hash)->toBeNull()
            ->and(DB::table('ai_runtimes')->where('id', $cursor->id)->value('provider_key'))->not->toBe('crsr_test')
            ->and($cursor->hasTool(AddCursorCloud::TOOL))->toBeTrue()
            ->and($cursor->isOnline())->toBeTrue();
    });

    it('refuses a key Cursor doesn\'t accept', function (): void {
        Http::fake(['api.cursor.com/v1/me' => Http::response(['error' => ['code' => 'unauthorized', 'message' => 'Invalid API key']], 401)]);
        $fixture = taskFixture();

        expectValidationError(fn () => app(AddCursorCloud::class)->handle($fixture['user'], AddCursorCloudData::from(['api_key' => 'nope'])), 'api_key');
    });

    it('runs only coding agents', function (): void {
        $fixture = cursorFixture();
        $data = fn (AgentKind $kind) => CreateAgentData::validateAndCreate([
            'name' => 'Cloud '.$kind->value,
            'kind' => $kind->value,
            'runtime_public_id' => $fixture['cursor']->public_id,
            'tool' => AddCursorCloud::TOOL,
        ]);

        expect(app(CreateAgent::class)->handle($fixture['user'], $data(AgentKind::Coding))->kind)->toBe(AgentKind::Coding);
        expectValidationError(fn () => app(CreateAgent::class)->handle($fixture['user'], $data(AgentKind::General)), 'kind');
    });
});

describe('a run on Cursor Cloud', function (): void {
    it('is started by a job when it is queued', function (): void {
        $fixture = cursorFixture();

        $run = startCodingRun($fixture);

        Queue::assertPushed(StartCursorCloudRunJob::class, fn (StartCursorCloudRunJob $job): bool => $job->runId === $run->id);
    });

    it('starts a Cursor cloud agent on the task\'s repository with the task, the kviqi tools and a new pull request', function (): void {
        $fixture = cursorFixture(cursorStarted());

        $run = startOnCursor($fixture);

        $attempt = AiRunAttempt::query()->where('run_id', $run->id)->sole();
        expect($run->status)->toBe(AgentRunStatus::Running)
            ->and($attempt->provider_agent_id)->toBe('bc-1')
            ->and($attempt->provider_run_id)->toBe('run-1')
            ->and($run->events()->orderBy('seq')->pluck('type')->all())->toBe(['run.started', 'run.external_link']);
        Queue::assertPushed(FollowCursorCloudRunJob::class, fn (FollowCursorCloudRunJob $job): bool => $job->attemptId === $attempt->id);
        Http::assertSent(function (Request $request): bool {
            if ($request->url() !== 'https://api.cursor.com/v1/agents') {
                return false;
            }

            return $request['repos'] === [['url' => 'https://github.com/acme/web.git', 'startingRef' => 'develop']]
                && $request['autoCreatePR'] === true
                && $request['workOnCurrentBranch'] === false
                && str_contains($request['prompt']['text'], 'Task: Pick a database')
                && $request['mcpServers'][0]['name'] === 'kviqi'
                && str_starts_with($request['mcpServers'][0]['headers']['Authorization'], 'Bearer ')
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('crsr_test:'));
        });
    });

    it('works in the task\'s open pull request when it has one', function (): void {
        $fixture = cursorFixture(cursorStarted());
        TaskPullRequest::factory()->create([
            'task_id' => $fixture['task']->id,
            'repository_id' => $fixture['repository']->id,
            'url' => 'https://github.com/acme/web/pull/9',
            'owner' => 'acme',
            'repo' => 'web',
            'number' => 9,
            'state' => PullRequestState::Open,
        ]);

        startOnCursor($fixture);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.cursor.com/v1/agents'
            && $request['repos'] === [['url' => 'https://github.com/acme/web.git', 'prUrl' => 'https://github.com/acme/web/pull/9']]
            && $request['workOnCurrentBranch'] === true
            && $request['autoCreatePR'] === false);
    });

    it('fails, saying why, when Cursor won\'t start it', function (): void {
        $fixture = cursorFixture(['api.cursor.com/v1/agents' => Http::response(['error' => ['code' => 'repository_access', 'message' => 'Cursor has no access to acme/web']], 403)]);

        $run = startOnCursor($fixture);

        expect($run->status)->toBe(AgentRunStatus::Failed)
            ->and($run->error_code)->toBe('cursor_failed')
            ->and($run->events()->sole()->payload['message'])->toBe('Cursor has no access to acme/web');
    });

    it('looks again while Cursor works, and finishes with its summary and pull request', function (): void {
        $fixture = cursorFixture([
            ...cursorStarted(),
            'api.cursor.com/v1/agents/bc-1/runs/run-1' => Http::sequence()
                ->push(['id' => 'run-1', 'status' => 'RUNNING'])
                ->push(['id' => 'run-1', 'status' => 'FINISHED', 'result' => 'Added Postgres.', 'git' => ['branches' => [['repoUrl' => 'github.com/acme/web', 'branch' => 'cursor/postgres', 'prUrl' => 'https://github.com/acme/web/pull/12']]]]),
        ]);
        $run = startOnCursor($fixture);
        $attempt = AiRunAttempt::query()->where('run_id', $run->id)->sole();

        app(FollowCursorCloudRun::class)->handle($attempt->fresh());
        Queue::assertPushed(FollowCursorCloudRunJob::class, 2);
        app(FollowCursorCloudRun::class)->handle($attempt->fresh());

        $run->refresh();
        expect($run->status)->toBe(AgentRunStatus::Succeeded)
            ->and($run->summary)->toBe('Added Postgres.')
            ->and($run->pull_request_url)->toBe('https://github.com/acme/web/pull/12')
            ->and($run->events()->orderBy('seq')->pluck('type')->last())->toBe('run.completed');
    });

    it('fails when Cursor\'s run ends in an error', function (): void {
        $fixture = cursorFixture([
            ...cursorStarted(),
            'api.cursor.com/v1/agents/bc-1/runs/run-1' => Http::response(['id' => 'run-1', 'status' => 'ERROR']),
        ]);
        $run = startOnCursor($fixture);

        app(FollowCursorCloudRun::class)->handle(AiRunAttempt::query()->where('run_id', $run->id)->sole());

        expect($run->fresh()->error_code)->toBe('cursor_error');
    });

    it('cancels at Cursor a run cancelled in kviqi', function (): void {
        $fixture = cursorFixture([
            ...cursorStarted(),
            'api.cursor.com/v1/agents/bc-1/runs/run-1/cancel' => Http::response(['id' => 'run-1']),
        ]);
        $attempt = AiRunAttempt::query()->where('run_id', startOnCursor($fixture)->id)->sole();
        $attempt->update(['finished_at' => now(), 'status' => AgentRunStatus::Cancelled]);

        app(FollowCursorCloudRun::class)->handle($attempt->fresh());

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.cursor.com/v1/agents/bc-1/runs/run-1/cancel');
    });

    it('stops a run that takes too long, at Cursor too', function (): void {
        $fixture = cursorFixture([
            ...cursorStarted(),
            'api.cursor.com/v1/agents/bc-1/runs/run-1/cancel' => Http::response(['id' => 'run-1']),
        ]);
        $run = startOnCursor($fixture);
        $attempt = AiRunAttempt::query()->where('run_id', $run->id)->sole();
        $attempt->update(['started_at' => now()->subMinutes(FollowCursorCloudRun::MAX_MINUTES + 1)]);

        app(FollowCursorCloudRun::class)->handle($attempt->fresh());

        expect($run->fresh()->error_code)->toBe('cursor_timed_out');
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/runs/run-1/cancel'));
        Http::assertNotSent(fn (Request $request): bool => $request->url() === 'https://api.cursor.com/v1/agents/bc-1/runs/run-1');
    });
});
