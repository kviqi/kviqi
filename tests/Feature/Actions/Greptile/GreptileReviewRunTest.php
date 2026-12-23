<?php

use App\Actions\Agent\CreateAgent;
use App\Actions\Agent\Data\CreateAgentData;
use App\Actions\AgentRun\CancelAgentRun;
use App\Actions\AgentRuntime\SyncRuntime;
use App\Actions\Greptile\ClearGreptileApiKey;
use App\Actions\Greptile\Data\UpdateGreptileApiKeyData;
use App\Actions\Greptile\FollowGreptileReviewRun;
use App\Actions\Greptile\Helpers\EnsureGreptileRuntime;
use App\Actions\Greptile\Helpers\StartGreptileReview;
use App\Actions\Greptile\SetGreptileApiKey;
use App\Actions\Greptile\StartGreptileReviewRun;
use App\Actions\PullRequest\Data\TaskPullRequestGreptileReviewData;
use App\Enums\AgentKind;
use App\Enums\AgentRunStatus;
use App\Enums\GreptileReviewStatus;
use App\Enums\PullRequestReviewDecision;
use App\Enums\PullRequestState;
use App\Enums\RuntimeKind;
use App\Jobs\FollowGreptileReviewRunJob;
use App\Jobs\RefreshPullRequestJob;
use App\Jobs\StartGreptileReviewRunJob;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRuntime;
use App\Models\StackGreptileSetting;
use App\Models\TaskPullRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    Http::preventStrayRequests();
    Queue::fake();
});

/**
 * A code review agent on the stack's Greptile runtime, with a Greptile key and open pull request
 * acme/web#12 on its task.
 *
 * @return array<string, mixed>
 */
function greptileRunFixture(): array
{
    $fixture = codingAgentFixture(kind: AgentKind::CodeReview);
    StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['greptile'] = app(EnsureGreptileRuntime::class)->handle($fixture['user']);
    $fixture['agent']->update(['runtime_id' => $fixture['greptile']->id, 'tool' => StartGreptileReviewRun::TOOL]);
    $fixture['pullRequest'] = TaskPullRequest::factory()->create([
        'task_id' => $fixture['task']->id,
        'repository_id' => $fixture['repository']->id,
        'url' => 'https://github.com/acme/web/pull/12',
        'owner' => 'acme',
        'repo' => 'web',
        'number' => 12,
        'state' => PullRequestState::Open,
    ]);

    return $fixture;
}

/**
 * Queues a review run of the fixture's agent and starts it on Greptile.
 *
 * @param  array<string, mixed>  $fixture
 */
function startOnGreptile(array $fixture): AiRun
{
    $run = startCodingRun($fixture);
    app(StartGreptileReviewRun::class)->handle($run);

    return $run->fresh();
}

/**
 * Starts a run on Greptile, then has Greptile answer `$review` when kviqi looks at rev_2.
 *
 * @param  array<string, mixed>  $fixture
 * @param  array<string, mixed>  $review
 */
function followGreptileRun(array $fixture, array $review, int $status = 200): AiRun
{
    fakeGreptileReviewRequest();
    Http::fake(['api.greptile.com/v1/code-reviews/rev_2' => Http::response(['id' => 'rev_2', 'skipReason' => null, 'failureReason' => null, 'result' => null, ...$review], $status)]);
    $run = startOnGreptile($fixture);

    app(FollowGreptileReviewRun::class)->handle(AiRunAttempt::query()->where('run_id', $run->id)->sole());

    return $run->fresh();
}

describe('the Greptile runtime', function (): void {
    it('is added once, shared, when a stack admin saves a Greptile key', function (): void {
        $fixture = stackFixture();
        Http::fake(['api.greptile.com/v1/whoami' => Http::response(['role' => 'ADMIN'])]);

        app(SetGreptileApiKey::class)->handle($fixture['admin'], UpdateGreptileApiKeyData::from(['api_key' => 'greptile_one']));
        app(SetGreptileApiKey::class)->handle($fixture['admin'], UpdateGreptileApiKeyData::from(['api_key' => 'greptile_two']));

        $runtime = AiRuntime::query()->where('stack_id', $fixture['stack']->id)->sole();
        expect($runtime->kind)->toBe(RuntimeKind::Greptile)
            ->and($runtime->is_shared)->toBeTrue()
            ->and($runtime->hasTool(StartGreptileReviewRun::TOOL))->toBeTrue()
            ->and($runtime->isOnline())->toBeTrue();
    });

    it('is removed with the Greptile key and brought back, with its agents, when a key is saved again', function (): void {
        $fixture = greptileRunFixture();
        Http::fake(['api.greptile.com/v1/whoami' => Http::response(['role' => 'ADMIN'])]);

        app(ClearGreptileApiKey::class)->handle($fixture['user']);
        expect($fixture['greptile']->fresh()->revoked_at)->not->toBeNull();

        app(SetGreptileApiKey::class)->handle($fixture['user'], UpdateGreptileApiKeyData::from(['api_key' => 'greptile_again']));
        expect($fixture['greptile']->fresh()->revoked_at)->toBeNull()
            ->and(AiRuntime::query()->where('stack_id', $fixture['stack']->id)->where('kind', RuntimeKind::Greptile)->count())->toBe(1);
    });

    it('runs only code review agents', function (): void {
        $fixture = greptileRunFixture();
        $data = fn (AgentKind $kind) => CreateAgentData::validateAndCreate([
            'name' => 'Greptile '.$kind->value,
            'kind' => $kind->value,
            'runtime_public_id' => $fixture['greptile']->public_id,
            'tool' => StartGreptileReviewRun::TOOL,
        ]);

        expect(app(CreateAgent::class)->handle($fixture['user'], $data(AgentKind::CodeReview))->kind)->toBe(AgentKind::CodeReview);
        expectValidationError(fn () => app(CreateAgent::class)->handle($fixture['user'], $data(AgentKind::Coding)), 'kind');
    });
});

describe('a code review run on Greptile', function (): void {
    it('is started by a job when it is queued', function (): void {
        $fixture = greptileRunFixture();

        $run = startCodingRun($fixture);

        Queue::assertPushed(StartGreptileReviewRunJob::class, fn (StartGreptileReviewRunJob $job): bool => $job->runId === $run->id);
    });

    it('starts a Greptile review of the pull request then follows it', function (): void {
        $fixture = greptileRunFixture();
        fakeGreptileReviewRequest();

        $run = startOnGreptile($fixture);

        $attempt = AiRunAttempt::query()->where('run_id', $run->id)->sole();
        expect($run->status)->toBe(AgentRunStatus::Running)
            ->and($attempt->provider_run_id)->toBe('rev_2')
            ->and($run->events()->orderBy('seq')->pluck('type')->all())->toBe(['run.started', 'run.external_link']);
        expect($fixture['pullRequest']->fresh()->greptile_review_id)->toBe('rev_2')
            ->and($fixture['pullRequest']->fresh()->greptile_status)->toBe(GreptileReviewStatus::Reviewing);
        Queue::assertPushed(FollowGreptileReviewRunJob::class, fn (FollowGreptileReviewRunJob $job): bool => $job->attemptId === $attempt->id);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request['repositoryId'] === '104829'
            && $request['mergeRequestKey'] === '12');
    });

    it('follows the review Greptile is already running instead of starting another', function (): void {
        $fixture = greptileRunFixture();
        fakeGreptileReviewRequest(listedStatus: 'REVIEWING_FILES');

        $run = startOnGreptile($fixture);

        expect(AiRunAttempt::query()->where('run_id', $run->id)->sole()->provider_run_id)->toBe('rev_2');
        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
    });

    it('sends the agent\'s instructions, cut to what Greptile accepts', function (?string $instructions, ?string $sent): void {
        $fixture = greptileRunFixture();
        $fixture['agent']->update(['instructions' => $instructions]);
        fakeGreptileReviewRequest();

        startOnGreptile($fixture);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && ($request->data()['instructions'] ?? null) === $sent);
    })->with([
        'short' => ['Look hard at the migrations.', 'Look hard at the migrations.'],
        'none' => [null, null],
        'too long' => [str_repeat('a', 1999).'🙂', str_repeat('a', 1999)],
    ]);

    it('waits for its turn instead of taking an older finished review, then starts its own', function (): void {
        $fixture = greptileRunFixture();
        fakeGreptileReviewRequest();
        app(StartGreptileReview::class)->claimTurn($fixture['stack']->id, $fixture['pullRequest']);

        $run = startOnGreptile($fixture);

        $attempt = AiRunAttempt::query()->where('run_id', $run->id)->sole();
        expect($run->status)->toBe(AgentRunStatus::Running)
            ->and($attempt->provider_run_id)->toBeNull();
        Queue::assertPushed(StartGreptileReviewRunJob::class, 2);
        Queue::assertNotPushed(FollowGreptileReviewRunJob::class);
        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');

        $this->travel(StartGreptileReview::COOLDOWN_SECONDS + 1)->seconds();
        app(StartGreptileReviewRun::class)->handle($run);

        expect($attempt->fresh()->provider_run_id)->toBe('rev_2');
        Queue::assertPushed(FollowGreptileReviewRunJob::class, 1);
    });

    it('stops waiting for its turn after the time limit', function (): void {
        $fixture = greptileRunFixture();
        fakeGreptileReviewRequest();
        app(StartGreptileReview::class)->claimTurn($fixture['stack']->id, $fixture['pullRequest']);
        $run = startOnGreptile($fixture);
        AiRunAttempt::query()->where('run_id', $run->id)->sole()->update(['started_at' => now()->subMinutes(FollowGreptileReviewRun::MAX_MINUTES + 1)]);

        app(StartGreptileReviewRun::class)->handle($run);

        expect($run->fresh()->status)->toBe(AgentRunStatus::Failed)
            ->and($run->fresh()->error_code)->toBe('greptile_timed_out');
    });

    it('goes on with a run an earlier try claimed before it broke off', function (): void {
        $fixture = greptileRunFixture();
        fakeGreptileReviewRequest();
        $run = startCodingRun($fixture);
        app(SyncRuntime::class)->claimRun($fixture['greptile'], $run);

        app(StartGreptileReviewRun::class)->handle($run->fresh());

        expect(AiRunAttempt::query()->where('run_id', $run->id)->sole()->provider_run_id)->toBe('rev_2');
        Queue::assertPushed(FollowGreptileReviewRunJob::class, 1);
    });

    it('follows the review an earlier try already started', function (): void {
        $fixture = greptileRunFixture();
        $run = startCodingRun($fixture);
        app(SyncRuntime::class)->claimRun($fixture['greptile'], $run);
        AiRunAttempt::query()->where('run_id', $run->id)->sole()->update(['provider_run_id' => 'rev_2']);

        app(StartGreptileReviewRun::class)->handle($run->fresh());

        Queue::assertPushed(FollowGreptileReviewRunJob::class, 1);
        Http::assertNothingSent();
    });

    it('leaves a run a person cancelled alone', function (): void {
        $fixture = greptileRunFixture();
        $run = startCodingRun($fixture);
        app(SyncRuntime::class)->claimRun($fixture['greptile'], $run);
        app(CancelAgentRun::class)->handle($run->fresh());

        app(StartGreptileReviewRun::class)->handle($run->fresh());

        Queue::assertNotPushed(FollowGreptileReviewRunJob::class);
        Http::assertNothingSent();
    });

    it('fails when the stack\'s Greptile runtime was removed', function (): void {
        $fixture = greptileRunFixture();
        $run = startCodingRun($fixture);
        $fixture['greptile']->update(['revoked_at' => now()]);

        app(StartGreptileReviewRun::class)->handle($run);

        expect($run->fresh()->status)->toBe(AgentRunStatus::Failed)
            ->and($run->fresh()->error_code)->toBe('greptile_removed');
    });

    it('fails the run when the job starting it fails', function (): void {
        $fixture = greptileRunFixture();
        $run = startCodingRun($fixture);
        app(SyncRuntime::class)->claimRun($fixture['greptile'], $run);

        (new StartGreptileReviewRunJob($run->id))->failed();

        expect($run->fresh()->status)->toBe(AgentRunStatus::Failed)
            ->and($run->fresh()->error_code)->toBe('greptile_error');
    });

    it('fails when Greptile does not start a review', function (): void {
        $fixture = greptileRunFixture();
        fakeGreptileReviewRequest(repositoryUnknownOnce: true);

        $run = startOnGreptile($fixture);

        expect($run->status)->toBe(AgentRunStatus::Failed)
            ->and($run->error_code)->toBe('greptile_failed');
        Queue::assertNotPushed(FollowGreptileReviewRunJob::class);
    });

    it('looks again later while Greptile is still reviewing', function (): void {
        $fixture = greptileRunFixture();

        $run = followGreptileRun($fixture, ['status' => 'GENERATING_SUMMARY']);

        expect($run->status)->toBe(AgentRunStatus::Running);
        Queue::assertPushed(FollowGreptileReviewRunJob::class, 2);
    });

    it('turns a completed review into the run\'s review and verdict', function (array $result, PullRequestReviewDecision $verdict, string $mentions): void {
        $fixture = greptileRunFixture();

        $run = followGreptileRun($fixture, ['status' => 'COMPLETED', 'result' => ['body' => 'Adds the export card.', 'riskLevel' => 'LOW', ...$result]]);

        expect($run->status)->toBe(AgentRunStatus::Succeeded)
            ->and($fixture['pullRequest']->fresh()->greptile_status)->toBe(GreptileReviewStatus::Completed)
            ->and($run->review_verdict)->toBe($verdict)
            ->and($run->summary)->toContain('Adds the export card.')
            ->and($run->summary)->toContain($mentions);
        Queue::assertPushed(RefreshPullRequestJob::class, fn (RefreshPullRequestJob $job): bool => $job->owner === 'acme' && $job->number === 12);
    })->with([
        'a clean review' => [['confidenceScore' => 5, 'findings' => []], PullRequestReviewDecision::Approved, 'scored the pull request 5/5'],
        'only minor findings' => [['confidenceScore' => 4, 'findings' => [['severity' => 'P2', 'title' => 'Rename a variable', 'filePath' => 'app/Foo.php', 'lineStart' => 3]]], PullRequestReviewDecision::Approved, 'P2 Rename a variable (`app/Foo.php:3`)'],
        'a blocking finding' => [['confidenceScore' => 4, 'findings' => [['severity' => 'P1', 'title' => 'Missing null check', 'filePath' => 'app/Bar.php', 'lineStart' => 12]]], PullRequestReviewDecision::ChangesRequested, 'P1 Missing null check (`app/Bar.php:12`)'],
        'a low score' => [['confidenceScore' => 2, 'findings' => []], PullRequestReviewDecision::ChangesRequested, 'scored the pull request 2/5'],
    ]);

    it('approves only from the score the stack asks for', function (?int $score, ?PullRequestReviewDecision $verdict, string $mentions, ?array $findings = []): void {
        $fixture = greptileRunFixture();
        $fixture['stack']->update(['greptile_minimum_score' => 5]);

        $run = followGreptileRun($fixture, ['status' => 'COMPLETED', 'result' => ['body' => 'Fine.', 'confidenceScore' => $score, 'findings' => $findings]]);

        expect($run->status)->toBe(AgentRunStatus::Succeeded)
            ->and($run->review_verdict)->toBe($verdict)
            ->and($run->summary)->toContain($mentions)
            ->and(TaskPullRequestGreptileReviewData::fromModel($fixture['pullRequest']->fresh(), 5)->verdict)->toBe($verdict);
    })->with([
        'reached' => [5, PullRequestReviewDecision::Approved, '5/5'],
        'one under' => [4, PullRequestReviewDecision::ChangesRequested, 'only approves pull requests Greptile scores 5/5'],
        'no score' => [null, null, 'gave no score'],
        'no findings list' => [5, null, 'gave no list of findings', null],
    ]);

    it('gives no verdict when Greptile finishes without a review, so the task stays put', function (): void {
        $fixture = greptileRunFixture();

        $run = followGreptileRun($fixture, ['status' => 'COMPLETED', 'result' => null]);

        expect($run->status)->toBe(AgentRunStatus::Succeeded)
            ->and($run->review_verdict)->toBeNull();
    });

    it('fails at once when Greptile refuses to show the review', function (): void {
        $fixture = greptileRunFixture();

        $run = followGreptileRun($fixture, ['title' => 'Not found'], 404);

        expect($run->status)->toBe(AgentRunStatus::Failed)
            ->and($run->error_code)->toBe('greptile_refused');
        Queue::assertPushed(FollowGreptileReviewRunJob::class, 1);
    });

    it('fails with Greptile\'s reason when it skips the review', function (): void {
        $fixture = greptileRunFixture();

        $run = followGreptileRun($fixture, ['status' => 'SKIPPED', 'skipReason' => 'TOO_MANY_FILES']);

        expect($run->status)->toBe(AgentRunStatus::Failed)
            ->and($run->error_code)->toBe('greptile_skipped')
            ->and($run->events()->where('type', 'run.failed')->sole()->payload['message'])->toBe('Greptile skipped the review: too many files.');
    });

    it('stops waiting when Greptile takes too long', function (): void {
        $fixture = greptileRunFixture();
        fakeGreptileReviewRequest();
        $run = startOnGreptile($fixture);
        $attempt = AiRunAttempt::query()->where('run_id', $run->id)->sole();
        $attempt->update(['started_at' => now()->subMinutes(FollowGreptileReviewRun::MAX_MINUTES + 1)]);

        app(FollowGreptileReviewRun::class)->handle($attempt->fresh());

        expect($run->fresh()->status)->toBe(AgentRunStatus::Failed)
            ->and($run->fresh()->error_code)->toBe('greptile_timed_out');
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/v1/code-reviews/rev_2'));
    });
});
