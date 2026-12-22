<?php

use App\Actions\Greptile\Helpers\StartGreptileReview;
use App\Actions\Greptile\RequestGreptileReview;
use App\Enums\GreptileReviewStatus;
use App\Events\StackWorkspaceChanged;
use App\Jobs\RefreshPullRequestJob;
use App\Models\StackGreptileSetting;
use App\Models\Task;
use App\Models\TaskPullRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    Http::preventStrayRequests();
    // The queued refresh reads the listed review again, which would replace the one just started.
    Queue::fake([RefreshPullRequestJob::class]);
});

/**
 * A stack with a Greptile key and a task with pull request acme/web#12.
 *
 * @param  array<string, mixed>  $attributes
 * @return array<string, mixed>
 */
function greptileRequestFixture(array $attributes = [], bool $withKey = true): array
{
    $fixture = taskFixture();

    if ($withKey) {
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
    }

    $fixture['task'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
    $fixture['pullRequest'] = TaskPullRequest::factory()->create([
        'task_id' => $fixture['task']->id,
        'owner' => 'acme',
        'repo' => 'web',
        'number' => 12,
        'url' => 'https://github.com/acme/web/pull/12',
        ...$attributes,
    ]);

    return $fixture;
}

/**
 * @param  array<string, mixed>  $fixture
 */
function requestFixtureReview(array $fixture): mixed
{
    return app(RequestGreptileReview::class)->handle($fixture['task'], $fixture['pullRequest']);
}

describe('RequestGreptileReview action', function (): void {
    it('starts a review that Greptile posts on the pull request, and stores it as running', function (): void {
        $fixture = greptileRequestFixture([
            'greptile_review_id' => 'rev_1',
            'greptile_status' => GreptileReviewStatus::Completed,
            'greptile_confidence_score' => 4,
            'greptile_findings_count' => 2,
            'greptile_synced_at' => now()->subHour(),
        ]);
        fakeGreptileReviewRequest();
        Event::fake([StackWorkspaceChanged::class]);
        $this->freezeSecond();

        $result = requestFixtureReview($fixture);

        expect($fixture['pullRequest']->fresh())
            ->greptile_review_id->toBe('rev_2')
            ->greptile_status->toBe(GreptileReviewStatus::Reviewing)
            ->greptile_confidence_score->toBeNull()
            ->greptile_findings_count->toBeNull()
            ->greptile_synced_at->toEqual(now());
        expect($result->greptile_available)->toBeTrue()
            ->and($result->greptile_review?->status)->toBe(GreptileReviewStatus::Reviewing);

        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://api.greptile.com/v1/repositories')
            && $request['remoteUrl'] === 'github.com/acme/web');
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://api.greptile.com/v1/code-reviews'
            && $request->hasHeader('Authorization', 'Bearer greptile_test_key')
            && $request->data() === ['changeType' => 'MERGE_REQUEST', 'repositoryId' => '104829', 'mergeRequestKey' => '12', 'post' => true]);
        Event::assertDispatched(StackWorkspaceChanged::class, fn (StackWorkspaceChanged $event): bool => $event->subject === 'task_pull_requests'
            && $event->publicId === $fixture['task']->public_id);
        Queue::assertPushed(RefreshPullRequestJob::class);
    });

    it('refuses without a Greptile key', function (): void {
        $fixture = greptileRequestFixture(withKey: false);

        expectValidationError(fn () => requestFixtureReview($fixture), 'pull_request');

        Http::assertNothingSent();
    });

    it('refuses while Greptile is reviewing the pull request, asked live whatever is stored', function (?GreptileReviewStatus $storedStatus): void {
        $fixture = greptileRequestFixture(['greptile_status' => $storedStatus, 'greptile_synced_at' => now()->subHour()]);
        fakeGreptileReviewRequest(listedStatus: 'REVIEWING_FILES');

        expectValidationError(fn () => requestFixtureReview($fixture), 'pull_request');

        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
        Queue::assertPushed(RefreshPullRequestJob::class, $storedStatus === GreptileReviewStatus::Reviewing ? 0 : 1);
    })->with([
        'stored as reviewing' => [GreptileReviewStatus::Reviewing],
        'stored as completed' => [GreptileReviewStatus::Completed],
        'nothing stored' => [null],
    ]);

    it('goes by the stored status when Greptile does not say whether it is reviewing', function (?GreptileReviewStatus $storedStatus, int $startedReviews): void {
        $fixture = greptileRequestFixture(['greptile_status' => $storedStatus, 'greptile_synced_at' => now()->subHour()]);
        fakeGreptileReviewRequest(listedStatus: null);

        if ($startedReviews === 0) {
            expectValidationError(fn () => requestFixtureReview($fixture), 'pull_request');
        } else {
            requestFixtureReview($fixture);
        }

        expect(Http::recorded(fn (Request $request): bool => $request->method() === 'POST'))->toHaveCount($startedReviews);
    })->with([
        'stored as reviewing' => [GreptileReviewStatus::Reviewing, 0],
        'stored as completed' => [GreptileReviewStatus::Completed, 1],
        'nothing stored' => [null, 1],
    ]);

    it('starts a review when the stored status is reviewing but Greptile has finished', function (): void {
        $fixture = greptileRequestFixture(['greptile_status' => GreptileReviewStatus::Reviewing, 'greptile_synced_at' => now()->subHour()]);
        fakeGreptileReviewRequest(listedStatus: 'COMPLETED');

        requestFixtureReview($fixture);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST');
    });

    it('looks the repository up in Greptile once a day', function (): void {
        $fixture = greptileRequestFixture();
        fakeGreptileReviewRequest();
        requestFixtureReview($fixture);
        $this->travel(StartGreptileReview::COOLDOWN_SECONDS + 1)->seconds();

        requestFixtureReview($fixture);

        expect(Http::recorded(fn (Request $request): bool => str_contains($request->url(), '/v1/repositories')))->toHaveCount(1);
    });

    it('sends a pull request at most once in ten minutes, across tasks', function (): void {
        $fixture = greptileRequestFixture();
        $otherTask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $sameOnOtherTask = TaskPullRequest::factory()->create([
            'task_id' => $otherTask->id, 'owner' => 'Acme', 'repo' => 'Web', 'number' => 12, 'url' => 'https://github.com/acme/web/pull/12',
        ]);
        fakeGreptileReviewRequest();
        requestFixtureReview($fixture);

        expectValidationError(fn () => app(RequestGreptileReview::class)->handle($otherTask, $sameOnOtherTask), 'pull_request');

        $this->travel(StartGreptileReview::COOLDOWN_SECONDS + 1)->seconds();
        requestFixtureReview($fixture);

        expect(Http::recorded(fn (Request $request): bool => $request->method() === 'POST'))->toHaveCount(2);
    });

    it('refuses and allows another try when Greptile does not start a review', function (bool $repositoryUnknownOnce, bool $startFailsOnce): void {
        $fixture = greptileRequestFixture(['greptile_status' => GreptileReviewStatus::Completed, 'greptile_synced_at' => now()]);
        fakeGreptileReviewRequest($repositoryUnknownOnce, $startFailsOnce);

        expectValidationError(fn () => requestFixtureReview($fixture), 'pull_request');
        expect($fixture['pullRequest']->fresh()->greptile_status)->toBe(GreptileReviewStatus::Completed);

        requestFixtureReview($fixture);

        expect($fixture['pullRequest']->fresh()->greptile_status)->toBe(GreptileReviewStatus::Reviewing);
    })->with([
        'repository unknown to Greptile' => [true, false],
        'review refused' => [false, true],
    ]);
});
