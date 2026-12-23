<?php

use App\Actions\AgentRun\SettleApprovedReview;
use App\Enums\AgentRunStatus;
use App\Enums\PullRequestReviewDecision;
use App\Jobs\SettleApprovedReviewJob;
use App\Models\AiRun;
use App\Models\StackGitHubSetting;
use App\Models\TaskComment;
use App\Models\TaskPullRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/**
 * Rune, from `laneFixture()`, approved acme/web#7 on a stack with a GitHub token, so the
 * task waits in Ready for review for the pull request's checks.
 *
 * @return array<string, mixed>
 */
function approvedReviewFixture(): array
{
    Http::preventStrayRequests();
    Queue::fake([SettleApprovedReviewJob::class]);

    $fixture = laneFixture();
    StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
    assignTaskToFixtureAgent($fixture);
    finishWorkingRun($fixture, 'Built it.');
    finishWorkingRun($fixture, 'Verdict: approve');
    $fixture['review'] = AiRun::query()->withoutGlobalScope('stack')->where('agent_id', $fixture['rune']->id)->sole();

    return $fixture;
}

/**
 * @param  array<string, mixed>  $fixture
 * @param  list<array<string, mixed>>  $checkRuns
 */
function settleApprovedReview(array $fixture, array $checkRuns, int $minutesLeft = 30): void
{
    fakeGitHubPullRequest('acme', 'web', 7, checkRuns: $checkRuns);
    app(SettleApprovedReview::class)->handle($fixture['review']->fresh(), $fixture['ready']->id, now()->addMinutes($minutesLeft));
}

/**
 * @param  array<string, mixed>  $fixture
 */
function runeComments(array $fixture): string
{
    return TaskComment::query()->where('task_id', $fixture['task']->id)->where('user_id', $fixture['rune']->user_id)->pluck('body')->implode("\n");
}

describe('SettleApprovedReview action', function (): void {
    it('waits for the checks instead of moving an approved task at once', function (): void {
        $fixture = approvedReviewFixture();

        expect(laneStatus($fixture))->toBe('ready');
        Queue::assertPushed(SettleApprovedReviewJob::class, fn (SettleApprovedReviewJob $job): bool => $job->runId === $fixture['review']->id
            && $job->statusId === $fixture['ready']->id
            && $job->queue === 'ai');
    });

    it('moves the task on when the checks passed or there are none', function (array $checkRuns): void {
        $fixture = approvedReviewFixture();

        settleApprovedReview($fixture, $checkRuns);

        expect(laneStatus($fixture))->toBe('testing');
    })->with([
        'passed' => [[gitHubCheckRun('completed', 'success')]],
        'none' => [[]],
    ]);

    it('sends the task back with the failing checks named, and the builder starts on them', function (): void {
        $fixture = approvedReviewFixture();

        settleApprovedReview($fixture, [gitHubCheckRun('completed', 'failure', 'Lint', 'https://github.com/acme/web/runs/9'), gitHubCheckRun('in_progress')]);

        expect(laneStatus($fixture))->toBe('in_progress')
            ->and(runeComments($fixture))->toContain('[Lint](<https://github.com/acme/web/runs/9>)')->not->toContain('[Tests]')
            ->and(AiRun::query()->withoutGlobalScope('stack')->where('agent_id', $fixture['karl']->id)->count())->toBe(2);
    });

    it('sends the task back for a failed check even when GitHub hides the other checks', function (): void {
        $fixture = approvedReviewFixture();
        fakeGitHubPullRequest('acme', 'web', 7, checkRuns: [gitHubCheckRun('completed', 'failure')], combinedStatus: null);

        app(SettleApprovedReview::class)->handle($fixture['review'], $fixture['ready']->id, now()->addMinutes(30));

        expect(laneStatus($fixture))->toBe('in_progress');
    });

    it('leaves the task for a person once it has been reviewed too often', function (): void {
        $fixture = approvedReviewFixture();
        AiRun::factory()->count(3)->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['karl']->id,
            'task_id' => $fixture['task']->id,
            'status' => AgentRunStatus::Succeeded,
            'pull_request_url' => $fixture['review']->pull_request_url,
            'review_verdict' => PullRequestReviewDecision::Approved,
        ]);

        settleApprovedReview($fixture, [gitHubCheckRun('completed', 'failure', 'Lint', 'https://github.com/acme/web/runs/9')]);

        expect(laneStatus($fixture))->toBe('ready')
            ->and(runeComments($fixture))->toContain('for someone to look at');
    });

    it('looks again later while checks run', function (): void {
        $fixture = approvedReviewFixture();

        settleApprovedReview($fixture, [gitHubCheckRun('in_progress')]);

        expect(laneStatus($fixture))->toBe('ready');
        Queue::assertPushed(SettleApprovedReviewJob::class, fn (SettleApprovedReviewJob $job): bool => $job->delay !== null);
    });

    it('stops waiting for checks that never finish and says so', function (): void {
        $fixture = approvedReviewFixture();

        settleApprovedReview($fixture, [gitHubCheckRun('in_progress')], minutesLeft: -1);

        expect(laneStatus($fixture))->toBe('ready')
            ->and(runeComments($fixture))->toContain('did not see its checks finish within 60 minutes');
        Queue::assertPushed(SettleApprovedReviewJob::class, 1);
    });

    it('waits when GitHub does not show the checks, rather than trust an old status', function (string $storedState, array $answers): void {
        $fixture = approvedReviewFixture();
        TaskPullRequest::query()->where('task_id', $fixture['task']->id)->update(['last_synced_at' => now()->subHour(), 'checks_state' => $storedState]);
        fakeGitHubPullRequest('acme', 'web', 7, ...$answers);

        app(SettleApprovedReview::class)->handle($fixture['review'], $fixture['ready']->id, now()->addMinutes(30));

        expect(laneStatus($fixture))->toBe('ready');
        Queue::assertPushed(SettleApprovedReviewJob::class, 2);
    })->with([
        'no pull request' => ['success', ['pull' => null]],
        'no checks at all, passed before' => ['success', ['checkRuns' => null, 'combinedStatus' => null]],
        'no checks at all, failed before' => ['failure', ['checkRuns' => null, 'combinedStatus' => null]],
        'only commit statuses' => ['success', ['checkRuns' => null]],
        'only check runs' => ['success', ['checkRuns' => [gitHubCheckRun('completed', 'success')], 'combinedStatus' => null]],
    ]);

    it('leaves a task alone that someone moved meanwhile', function (): void {
        $fixture = approvedReviewFixture();
        $fixture['task']->fresh()->update(['status_id' => $fixture['open']->id]);

        settleApprovedReview($fixture, [gitHubCheckRun('completed', 'success')]);

        expect(laneStatus($fixture))->toBe($fixture['open']->key);
        Http::assertNothingSent();
    });

    it('leaves a task alone that someone moves while GitHub answers', function (string $conclusion): void {
        $fixture = approvedReviewFixture();
        Http::fake(function () use ($fixture): null {
            $fixture['task']->fresh()->update(['status_id' => $fixture['open']->id]);

            return null;
        });

        settleApprovedReview($fixture, [gitHubCheckRun('completed', $conclusion)]);

        expect(laneStatus($fixture))->toBe($fixture['open']->key)
            ->and(runeComments($fixture))->not->toContain('its checks are failing');
    })->with(['success', 'failure']);

    it('leaves the task to a newer review that starts while GitHub answers', function (): void {
        $fixture = approvedReviewFixture();
        Http::fake(function () use ($fixture): null {
            AiRun::factory()->create([
                'stack_id' => $fixture['stack']->id,
                'agent_id' => $fixture['rune']->id,
                'task_id' => $fixture['task']->id,
            ]);

            return null;
        });

        settleApprovedReview($fixture, [gitHubCheckRun('completed', 'success')]);

        expect(laneStatus($fixture))->toBe('ready');
    });
});
