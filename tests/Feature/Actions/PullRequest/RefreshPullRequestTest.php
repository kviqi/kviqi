<?php

use App\Actions\PullRequest\RefreshPullRequest;
use App\Enums\GreptileReviewStatus;
use App\Enums\GreptileRiskLevel;
use App\Enums\PullRequestChecksState;
use App\Enums\PullRequestReviewDecision;
use App\Enums\PullRequestState;
use App\Events\StackWorkspaceChanged;
use App\Models\StackGitHubSetting;
use App\Models\StackGreptileSetting;
use App\Models\Task;
use App\Models\TaskPullRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

/**
 * A stack with a GitHub token and a task with pull request acme/web#12, never refreshed unless
 * `$attributes` says so.
 *
 * @param  array<string, mixed>  $attributes
 * @return array<string, mixed>
 */
function refreshPullRequestFixture(array $attributes = [], bool $withToken = true): array
{
    $fixture = taskFixture();

    if ($withToken) {
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
    }

    $fixture['task'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
    $fixture['pullRequest'] = refreshPullRequestRow($fixture['task'], $attributes);

    return $fixture;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function refreshPullRequestRow(Task $task, array $attributes = []): TaskPullRequest
{
    return TaskPullRequest::factory()->create([
        'task_id' => $task->id,
        'owner' => 'acme',
        'repo' => 'web',
        'number' => 12,
        'url' => 'https://github.com/acme/web/pull/12',
        ...$attributes,
    ]);
}

/**
 * @param  array<string, mixed>  $fixture
 */
function refreshFixturePullRequest(array $fixture): TaskPullRequest
{
    app(RefreshPullRequest::class)->handle($fixture['stack']->id, 'acme', 'web', 12);

    return $fixture['pullRequest']->fresh();
}

/**
 * @return array<string, string>
 */
function gitHubReview(string $reviewer, string $state): array
{
    return ['user' => ['login' => $reviewer], 'state' => $state];
}

describe('RefreshPullRequest action', function (): void {
    it('copies the title, branch, author and sync time with the stack token', function (): void {
        $fixture = refreshPullRequestFixture();
        fakeGitHubPullRequest('acme', 'web', 12);
        $this->freezeSecond();

        expect(refreshFixturePullRequest($fixture))
            ->title->toBe('Add login')
            ->state->toBe(PullRequestState::Open)
            ->head_branch->toBe('feature/login')
            ->author_login->toBe('octocat')
            ->last_synced_at->toEqual(now());

        Http::assertSentCount(5);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer github_pat_test_token'));
        Http::assertSent(fn (Request $request): bool => str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/commits/abc123/check-runs'));
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/commits/abc123/status'));
    });

    it('updates every task in the stack with that pull request, and no other', function (): void {
        $fixture = refreshPullRequestFixture();
        $otherTask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $sameInOtherCase = refreshPullRequestRow($otherTask, ['owner' => 'Acme', 'repo' => 'Web']);
        $otherNumber = refreshPullRequestRow($otherTask, ['number' => 13]);
        $otherStack = refreshPullRequestFixture(withToken: false);
        fakeGitHubPullRequest('acme', 'web', 12);

        refreshFixturePullRequest($fixture);

        expect($fixture['pullRequest']->fresh()->title)->toBe('Add login')
            ->and($sameInOtherCase->fresh()->title)->toBe('Add login')
            ->and($otherNumber->fresh()->last_synced_at)->toBeNull()
            ->and($otherStack['pullRequest']->fresh()->last_synced_at)->toBeNull();
        Http::assertSentCount(5);
    });

    it('reads the state', function (array $pull, PullRequestState $state): void {
        $fixture = refreshPullRequestFixture();
        fakeGitHubPullRequest('acme', 'web', 12, pull: $pull);

        expect(refreshFixturePullRequest($fixture)->state)->toBe($state);
    })->with([
        'open' => [[], PullRequestState::Open],
        'draft' => [['draft' => true], PullRequestState::Draft],
        'closed' => [['state' => 'closed'], PullRequestState::Closed],
        'merged' => [['state' => 'closed', 'merged' => true, 'merged_at' => '2026-11-12T10:00:00Z'], PullRequestState::Merged],
        'merged by date only' => [['state' => 'closed', 'merged_at' => '2026-11-12T10:00:00Z'], PullRequestState::Merged],
        'closed draft' => [['state' => 'closed', 'draft' => true], PullRequestState::Closed],
    ]);

    it('decides the review from the latest review of each reviewer', function (array $reviews, array $pull, PullRequestReviewDecision $decision): void {
        $fixture = refreshPullRequestFixture();
        fakeGitHubPullRequest('acme', 'web', 12, pull: $pull, reviews: $reviews);

        expect(refreshFixturePullRequest($fixture)->review_decision)->toBe($decision);
    })->with([
        'approved after asking for changes' => [
            [gitHubReview('alice', 'CHANGES_REQUESTED'), gitHubReview('alice', 'APPROVED')], [], PullRequestReviewDecision::Approved,
        ],
        'asked for changes after approving' => [
            [gitHubReview('alice', 'APPROVED'), gitHubReview('alice', 'CHANGES_REQUESTED')], [], PullRequestReviewDecision::ChangesRequested,
        ],
        'changes requested beats another approval' => [
            [gitHubReview('alice', 'APPROVED'), gitHubReview('bob', 'CHANGES_REQUESTED')], [], PullRequestReviewDecision::ChangesRequested,
        ],
        'a comment does not undo an approval' => [
            [gitHubReview('alice', 'APPROVED'), gitHubReview('alice', 'COMMENTED')], [], PullRequestReviewDecision::Approved,
        ],
        'a dismissed review no longer counts' => [
            [gitHubReview('alice', 'APPROVED'), gitHubReview('alice', 'DISMISSED')], [], PullRequestReviewDecision::None,
        ],
        'a dismissed request for changes leaves the approval' => [
            [gitHubReview('alice', 'DISMISSED'), gitHubReview('bob', 'APPROVED')], [], PullRequestReviewDecision::Approved,
        ],
        'a pending reviewer' => [
            [], ['requested_reviewers' => [['login' => 'carol']]], PullRequestReviewDecision::ReviewRequired,
        ],
        'a pending team' => [
            [gitHubReview('alice', 'COMMENTED')], ['requested_teams' => [['slug' => 'web']]], PullRequestReviewDecision::ReviewRequired,
        ],
        'an approval with another reviewer still pending' => [
            [gitHubReview('alice', 'APPROVED')], ['requested_reviewers' => [['login' => 'carol']]], PullRequestReviewDecision::Approved,
        ],
        'no reviews' => [
            [], [], PullRequestReviewDecision::None,
        ],
    ]);

    it('summarises the check runs', function (array $checkRuns, PullRequestChecksState $state): void {
        $fixture = refreshPullRequestFixture();
        fakeGitHubPullRequest('acme', 'web', 12, checkRuns: $checkRuns);

        expect(refreshFixturePullRequest($fixture)->checks_state)->toBe($state);
    })->with([
        'a failure' => [[gitHubCheckRun('completed', 'success'), gitHubCheckRun('completed', 'failure')], PullRequestChecksState::Failure],
        'a time-out' => [[gitHubCheckRun('completed', 'timed_out')], PullRequestChecksState::Failure],
        'a cancelled run' => [[gitHubCheckRun('completed', 'cancelled')], PullRequestChecksState::Failure],
        'action required' => [[gitHubCheckRun('completed', 'action_required')], PullRequestChecksState::Failure],
        'a startup failure' => [[gitHubCheckRun('completed', 'startup_failure')], PullRequestChecksState::Failure],
        'a failure beats an unfinished run' => [[gitHubCheckRun('in_progress'), gitHubCheckRun('completed', 'failure')], PullRequestChecksState::Failure],
        'an unfinished run' => [[gitHubCheckRun('completed', 'success'), gitHubCheckRun('in_progress')], PullRequestChecksState::Pending],
        'a queued run' => [[gitHubCheckRun('queued')], PullRequestChecksState::Pending],
        'all done' => [[gitHubCheckRun('completed', 'success'), gitHubCheckRun('completed', 'neutral'), gitHubCheckRun('completed', 'skipped')], PullRequestChecksState::Success],
        'no checks' => [[], PullRequestChecksState::None],
    ]);

    it('combines check runs with the commit status', function (): void {
        $fixture = refreshPullRequestFixture();
        fakeGitHubPullRequest('acme', 'web', 12, checkRuns: [gitHubCheckRun('completed', 'success')], combinedStatus: ['state' => 'error', 'total_count' => 1]);

        expect(refreshFixturePullRequest($fixture)->checks_state)->toBe(PullRequestChecksState::Failure);
    });

    it('lists every check by name, failing ones first, with web links only', function (): void {
        $fixture = refreshPullRequestFixture();
        fakeGitHubPullRequest('acme', 'web', 12, checkRuns: [
            gitHubCheckRun('completed', 'skipped', name: 'Docs', url: 'https://github.com/acme/web/runs/1'),
            gitHubCheckRun('completed', 'success', name: 'Tests', url: 'https://github.com/acme/web/runs/2'),
            gitHubCheckRun('in_progress', name: 'Rust', url: 'https://github.com/acme/web/runs/3'),
        ], combinedStatus: ['state' => 'failure', 'total_count' => 1, 'statuses' => [
            ['context' => 'ci/lint', 'state' => 'error', 'target_url' => 'javascript:alert(1)'],
        ]]);

        expect(refreshFixturePullRequest($fixture)->checks)->toBe([
            ['name' => 'ci/lint', 'state' => 'failure', 'url' => null],
            ['name' => 'Rust', 'state' => 'pending', 'url' => 'https://github.com/acme/web/runs/3'],
            ['name' => 'Tests', 'state' => 'success', 'url' => 'https://github.com/acme/web/runs/2'],
            ['name' => 'Docs', 'state' => 'none', 'url' => 'https://github.com/acme/web/runs/1'],
        ]);
    });

    it('reads the GitHub Actions jobs when the token may not see check runs', function (): void {
        $fixture = refreshPullRequestFixture();
        fakeGitHubPullRequest('acme', 'web', 12, checkRuns: null, workflowRuns: [
            ['id' => 1, ...gitHubCheckRun('completed', 'failure', name: 'CI', url: 'https://github.com/acme/web/actions/runs/1')],
            ['id' => 2, ...gitHubCheckRun('queued', name: 'Rust', url: 'https://github.com/acme/web/actions/runs/2')],
        ], jobs: [1 => [
            gitHubCheckRun('completed', 'success', name: 'Tests', url: 'https://github.com/acme/web/actions/runs/1/job/5'),
            gitHubCheckRun('completed', 'failure', name: 'Lint', url: 'https://github.com/acme/web/actions/runs/1/job/6'),
        ]]);

        expect(refreshFixturePullRequest($fixture))
            ->checks_state->toBe(PullRequestChecksState::Failure)
            ->checks->toBe([
                ['name' => 'Lint', 'state' => 'failure', 'url' => 'https://github.com/acme/web/actions/runs/1/job/6'],
                ['name' => 'Rust', 'state' => 'pending', 'url' => 'https://github.com/acme/web/actions/runs/2'],
                ['name' => 'Tests', 'state' => 'success', 'url' => 'https://github.com/acme/web/actions/runs/1/job/5'],
            ]);
    });

    it('cannot say the checks passed when GitHub has more of them than one page', function (int $total, PullRequestChecksState $expected): void {
        $fixture = refreshPullRequestFixture();
        Http::fake(['*/check-runs*' => Http::response(['total_count' => $total, 'check_runs' => [gitHubCheckRun('completed', 'success')]])]);
        fakeGitHubPullRequest('acme', 'web', 12);

        expect(app(RefreshPullRequest::class)->handle($fixture['stack']->id, 'acme', 'web', 12))->toBe($expected);
    })->with([
        'all of them' => [1, PullRequestChecksState::Success],
        'more than kviqi read' => [101, PullRequestChecksState::Pending],
    ]);

    it('counts a workflow that has not finished as running, even when all its jobs so far passed', function (string $status): void {
        $fixture = refreshPullRequestFixture();
        fakeGitHubPullRequest('acme', 'web', 12, checkRuns: null, workflowRuns: [
            ['id' => 1, ...gitHubCheckRun($status, name: 'Deploy', url: 'https://github.com/acme/web/actions/runs/1')],
        ], jobs: [1 => [gitHubCheckRun('completed', 'success', name: 'Build')]]);

        expect(refreshFixturePullRequest($fixture))
            ->checks_state->toBe(PullRequestChecksState::Pending)
            ->checks->toBe([
                ['name' => 'Deploy', 'state' => 'pending', 'url' => 'https://github.com/acme/web/actions/runs/1'],
                ['name' => 'Build', 'state' => 'success', 'url' => null],
            ]);
    })->with(['in_progress', 'waiting']);

    it('keeps the earlier review decision when the reviews call fails', function (): void {
        $fixture = refreshPullRequestFixture(['review_decision' => PullRequestReviewDecision::Approved, 'checks_state' => PullRequestChecksState::Pending]);
        fakeGitHubPullRequest('acme', 'web', 12, reviews: null, checkRuns: [gitHubCheckRun('completed', 'success')]);

        expect(refreshFixturePullRequest($fixture))
            ->review_decision->toBe(PullRequestReviewDecision::Approved)
            ->checks_state->toBe(PullRequestChecksState::Success)
            ->last_synced_at->not->toBeNull();
    });

    it('keeps the earlier checks when neither checks call answers', function (): void {
        $fixture = refreshPullRequestFixture(['review_decision' => PullRequestReviewDecision::None, 'checks_state' => PullRequestChecksState::Failure]);
        fakeGitHubPullRequest('acme', 'web', 12, reviews: [gitHubReview('alice', 'APPROVED')], checkRuns: null, combinedStatus: null);

        expect(refreshFixturePullRequest($fixture))
            ->review_decision->toBe(PullRequestReviewDecision::Approved)
            ->checks_state->toBe(PullRequestChecksState::Failure);
    });

    it('uses the commit status when the check runs call fails', function (): void {
        $fixture = refreshPullRequestFixture(['checks_state' => PullRequestChecksState::Failure]);
        fakeGitHubPullRequest('acme', 'web', 12, checkRuns: null, combinedStatus: ['state' => 'success', 'total_count' => 2]);

        expect(refreshFixturePullRequest($fixture)->checks_state)->toBe(PullRequestChecksState::Success);
    });

    it('keeps the earlier checks when the pull request has no head commit', function (): void {
        $fixture = refreshPullRequestFixture(['checks_state' => PullRequestChecksState::Success]);
        fakeGitHubPullRequest('acme', 'web', 12, pull: ['head' => ['ref' => 'feature/login']]);

        expect(refreshFixturePullRequest($fixture)->checks_state)->toBe(PullRequestChecksState::Success);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/commits/'));
    });

    it('changes nothing when GitHub does not answer about the pull request', function (): void {
        $syncedAt = now()->subHour()->startOfSecond();
        $fixture = refreshPullRequestFixture(['title' => 'Old title', 'state' => PullRequestState::Open, 'last_synced_at' => $syncedAt]);
        fakeGitHubPullRequest('acme', 'web', 12, pull: null);
        Event::fake([StackWorkspaceChanged::class]);

        expect(refreshFixturePullRequest($fixture))
            ->title->toBe('Old title')
            ->state->toBe(PullRequestState::Open)
            ->last_synced_at->toEqual($syncedAt);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/commits/'));
        Event::assertNotDispatched(StackWorkspaceChanged::class);
    });

    it('does nothing without a token', function (): void {
        $fixture = refreshPullRequestFixture(withToken: false);

        expect(refreshFixturePullRequest($fixture)->last_synced_at)->toBeNull();
        Http::assertNothingSent();
    });

    it('does nothing when the stored token cannot be decrypted', function (): void {
        $fixture = refreshPullRequestFixture();
        DB::table('stack_github_settings')->where('stack_id', $fixture['stack']->id)->update(['token' => 'not-encrypted']);

        expect(refreshFixturePullRequest($fixture)->last_synced_at)->toBeNull();
        Http::assertNothingSent();
    });

    it('broadcasts the task only when its status changed', function (): void {
        $fixture = refreshPullRequestFixture();
        fakeGitHubPullRequest('acme', 'web', 12);
        Event::fake([StackWorkspaceChanged::class]);

        refreshFixturePullRequest($fixture);
        Event::assertDispatchedTimes(StackWorkspaceChanged::class, 1);
        Event::assertDispatched(StackWorkspaceChanged::class, fn (StackWorkspaceChanged $event): bool => $event->subject === 'task_pull_requests'
            && $event->publicId === $fixture['task']->public_id
            && $event->stackPublicId === $fixture['stack']->public_id);

        refreshFixturePullRequest($fixture);
        Event::assertDispatchedTimes(StackWorkspaceChanged::class, 1);
    });
});

/**
 * Greptile's answer to the newest review of acme/web#12: no review when `$review` is null,
 * a 500 when `$fails`.
 *
 * @param  array<string, mixed>|null  $review  merged over a completed review
 */
function fakeGreptileReview(?array $review = [], bool $fails = false): void
{
    $items = $review === null ? [] : [array_replace([
        'id' => 'rev_1',
        'status' => 'COMPLETED',
        'skipReason' => null,
        'failureReason' => null,
        'mergeRequestKey' => '12',
        'result' => [
            'confidenceScore' => 4,
            'riskLevel' => 'MEDIUM',
            'findings' => [
                ['id' => 'f1', 'severity' => 'P1', 'title' => 'Null check missing'],
                ['id' => 'f2', 'severity' => 'P2', 'title' => 'Naming'],
                ['id' => 'f3', 'severity' => 'P2', 'title' => 'Naming'],
            ],
        ],
    ], $review)];

    Http::fake([
        'api.greptile.com/v1/code-reviews*' => $fails
            ? Http::response(['title' => 'Server Error'], 500)
            : Http::response(['items' => $items, 'nextCursor' => null]),
    ]);
}

describe('RefreshPullRequest with a Greptile key', function (): void {
    it('stores the newest completed review next to the GitHub status', function (): void {
        $fixture = refreshPullRequestFixture();
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
        fakeGitHubPullRequest('acme', 'web', 12);
        fakeGreptileReview();
        $this->freezeSecond();

        expect(refreshFixturePullRequest($fixture))
            ->title->toBe('Add login')
            ->greptile_review_id->toBe('rev_1')
            ->greptile_status->toBe(GreptileReviewStatus::Completed)
            ->greptile_confidence_score->toBe(4)
            ->greptile_risk_level->toBe(GreptileRiskLevel::Medium)
            ->greptile_findings_count->toBe(3)
            ->greptile_blocking_findings_count->toBe(1)
            ->greptile_synced_at->toEqual(now());

        Http::assertSent(function (Request $request): bool {
            if (! str_starts_with($request->url(), 'https://api.greptile.com/v1/code-reviews')) {
                return false;
            }

            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $request->hasHeader('Authorization', 'Bearer greptile_test_key')
                && $query === ['remoteUrl' => 'github.com/acme/web', 'mergeRequestKey' => '12', 'pageSize' => '1'];
        });
    });

    it('reads Greptile without a GitHub token', function (): void {
        $fixture = refreshPullRequestFixture(withToken: false);
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
        fakeGreptileReview(['status' => 'REVIEWING_FILES', 'result' => null]);

        expect(refreshFixturePullRequest($fixture))
            ->greptile_status->toBe(GreptileReviewStatus::Reviewing)
            ->greptile_confidence_score->toBeNull()
            ->greptile_findings_count->toBeNull()
            ->greptile_synced_at->not->toBeNull()
            ->last_synced_at->toBeNull();
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'api.github.com'));
    });

    it('stores why Greptile skipped or failed a review', function (array $review, GreptileReviewStatus $status, ?string $skipReason, ?string $failureReason): void {
        $fixture = refreshPullRequestFixture(withToken: false);
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
        fakeGreptileReview($review);

        expect(refreshFixturePullRequest($fixture))
            ->greptile_status->toBe($status)
            ->greptile_skip_reason->toBe($skipReason)
            ->greptile_failure_reason->toBe($failureReason);
    })->with([
        'skipped' => [['status' => 'SKIPPED', 'skipReason' => 'CREDITS_EXHAUSTED', 'result' => null], GreptileReviewStatus::Skipped, 'CREDITS_EXHAUSTED', null],
        'failed' => [['status' => 'FAILED', 'failureReason' => 'SCM_ACCESS_LOST', 'result' => null], GreptileReviewStatus::Failed, null, 'SCM_ACCESS_LOST'],
    ]);

    it('clears an earlier review when Greptile has none for the pull request', function (): void {
        $fixture = refreshPullRequestFixture([
            'greptile_review_id' => 'rev_old',
            'greptile_status' => GreptileReviewStatus::Completed,
            'greptile_confidence_score' => 5,
            'greptile_synced_at' => now()->subHour(),
        ], withToken: false);
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
        fakeGreptileReview(null);

        expect(refreshFixturePullRequest($fixture))
            ->greptile_review_id->toBeNull()
            ->greptile_status->toBeNull()
            ->greptile_confidence_score->toBeNull();
    });

    it('keeps the stored review when Greptile does not answer, and still copies the GitHub status', function (): void {
        $syncedAt = now()->subHour()->startOfSecond();
        $fixture = refreshPullRequestFixture([
            'greptile_status' => GreptileReviewStatus::Completed,
            'greptile_confidence_score' => 5,
            'greptile_synced_at' => $syncedAt,
        ]);
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
        fakeGitHubPullRequest('acme', 'web', 12);
        fakeGreptileReview(fails: true);

        expect(refreshFixturePullRequest($fixture))
            ->title->toBe('Add login')
            ->greptile_status->toBe(GreptileReviewStatus::Completed)
            ->greptile_confidence_score->toBe(5)
            ->greptile_synced_at->toEqual($syncedAt);
    });

    it('keeps the stored GitHub status when only Greptile answers', function (): void {
        $syncedAt = now()->subHour()->startOfSecond();
        $fixture = refreshPullRequestFixture(['title' => 'Old title', 'last_synced_at' => $syncedAt]);
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
        fakeGitHubPullRequest('acme', 'web', 12, pull: null);
        fakeGreptileReview();

        expect(refreshFixturePullRequest($fixture))
            ->title->toBe('Old title')
            ->last_synced_at->toEqual($syncedAt)
            ->greptile_status->toBe(GreptileReviewStatus::Completed);
    });

    it('broadcasts the task when only the Greptile review changed', function (): void {
        $fixture = refreshPullRequestFixture([
            'greptile_review_id' => 'rev_1',
            'greptile_status' => GreptileReviewStatus::Reviewing,
            'greptile_synced_at' => now()->subMinutes(2),
        ], withToken: false);
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
        fakeGreptileReview();
        Event::fake([StackWorkspaceChanged::class]);

        refreshFixturePullRequest($fixture);
        Event::assertDispatchedTimes(StackWorkspaceChanged::class, 1);

        refreshFixturePullRequest($fixture);
        Event::assertDispatchedTimes(StackWorkspaceChanged::class, 1);
    });

    it('ignores values Greptile sends that this version does not know', function (): void {
        $fixture = refreshPullRequestFixture(withToken: false);
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
        fakeGreptileReview(['status' => 'SOMETHING_NEW', 'result' => ['confidenceScore' => 9, 'riskLevel' => 'EXTREME', 'findings' => 'oops']]);

        expect(refreshFixturePullRequest($fixture))
            ->greptile_status->toBeNull()
            ->greptile_confidence_score->toBeNull()
            ->greptile_risk_level->toBeNull()
            ->greptile_findings_count->toBeNull()
            ->greptile_synced_at->not->toBeNull();
    });
});
