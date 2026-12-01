<?php

use App\Actions\PullRequest\AttachPullRequest;
use App\Actions\PullRequest\Data\AttachPullRequestData;
use App\Actions\PullRequest\Data\TaskPullRequestData;
use App\Actions\PullRequest\DetachPullRequest;
use App\Jobs\RefreshPullRequestJob;
use App\Models\AiRepository;
use App\Models\StackGitHubSetting;
use App\Models\Task;
use App\Models\TaskPullRequest;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();
    Bus::fake([RefreshPullRequestJob::class]);
});

/**
 * @return array<string, mixed>
 */
function attachPullRequestFixture(bool $withToken = false): array
{
    $fixture = taskFixture();
    $fixture['task'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();

    if ($withToken) {
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
    }

    return $fixture;
}

/**
 * @param  array<string, mixed>  $fixture
 */
function attachPullRequestUrl(array $fixture, string $url, ?Task $task = null): TaskPullRequestData
{
    return app(AttachPullRequest::class)->handle($fixture['user'], $task ?? $fixture['task'], AttachPullRequestData::from(['url' => $url]));
}

describe('AttachPullRequest action', function (): void {
    it('accepts a pull request link and stores a clean URL', function (string $url): void {
        $fixture = attachPullRequestFixture();

        $result = attachPullRequestUrl($fixture, $url);

        expect($result->url)->toBe('https://github.com/acme/web/pull/12')
            ->and($result->owner)->toBe('acme')
            ->and($result->repo)->toBe('web')
            ->and($result->number)->toBe(12);

        expect(TaskPullRequest::query()->where('task_id', $fixture['task']->id)->sole())
            ->url->toBe('https://github.com/acme/web/pull/12')
            ->attached_by->toBe($fixture['user']->id);
    })->with([
        'plain' => 'https://github.com/acme/web/pull/12',
        'files tab' => 'https://github.com/acme/web/pull/12/files',
        'query string' => 'https://github.com/acme/web/pull/12?diff=split',
        'anchor with www and spaces' => '  http://www.github.com/acme/web/pull/12#issuecomment-1  ',
    ]);

    it('rejects a link that is not a GitHub pull request', function (string $url): void {
        $fixture = attachPullRequestFixture();

        expectValidationError(fn () => attachPullRequestUrl($fixture, $url), 'url');

        expect($fixture['task']->pullRequests()->exists())->toBeFalse();
    })->with([
        'another host' => 'https://gitlab.com/acme/web/pull/12',
        'a lookalike host' => 'https://github.com.evil.test/acme/web/pull/12',
        'github in the path' => 'https://evil.test/github.com/acme/web/pull/12',
        'an issue' => 'https://github.com/acme/web/issues/12',
        'number zero' => 'https://github.com/acme/web/pull/0',
        'no number' => 'https://github.com/acme/web/pull/',
        'not a link' => 'acme/web#12',
        'a parent directory as the repository' => 'https://github.com/acme/../pull/1',
        'the current directory as the repository' => 'https://github.com/acme/./pull/1',
    ]);

    it('rejects a pull request that is already on the task, in any case', function (): void {
        $fixture = attachPullRequestFixture();
        attachPullRequestUrl($fixture, 'https://github.com/acme/web/pull/12');

        expectValidationError(fn () => attachPullRequestUrl($fixture, 'https://github.com/ACME/Web/pull/12/files'), 'url');

        expect($fixture['task']->pullRequests()->count())->toBe(1);
    });

    it('allows the same pull request on another task', function (): void {
        $fixture = attachPullRequestFixture();
        $otherTask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        attachPullRequestUrl($fixture, 'https://github.com/acme/web/pull/12');

        attachPullRequestUrl($fixture, 'https://github.com/acme/web/pull/12', $otherTask);

        expect($otherTask->pullRequests()->count())->toBe(1);
    });

    it('links the stack repository with the same name in any case', function (): void {
        $fixture = attachPullRequestFixture();
        $repository = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Acme/Web']);
        AiRepository::factory()->create(['name' => 'acme/api']);

        $matched = attachPullRequestUrl($fixture, 'https://github.com/acme/web/pull/12');
        $foreign = attachPullRequestUrl($fixture, 'https://github.com/acme/api/pull/3');

        expect($matched->repository_public_id)->toBe($repository->public_id)
            ->and($foreign->repository_public_id)->toBeNull();
    });

    it('shows the link without status and queues nothing when the stack has no token', function (): void {
        $fixture = attachPullRequestFixture();

        $result = attachPullRequestUrl($fixture, 'https://github.com/acme/web/pull/12');

        expect($result->status_available)->toBeFalse()
            ->and($result->state)->toBeNull()
            ->and($result->review_decision)->toBeNull()
            ->and($result->checks_state)->toBeNull();

        Bus::assertNotDispatched(RefreshPullRequestJob::class);
        Http::assertNothingSent();
    });

    it('queues a status refresh on the ai queue instead of calling GitHub', function (): void {
        $fixture = attachPullRequestFixture(withToken: true);

        $result = attachPullRequestUrl($fixture, 'https://github.com/acme/web/pull/12/files');

        expect($result->status_available)->toBeFalse();
        Bus::assertDispatchedTimes(RefreshPullRequestJob::class, 1);
        Bus::assertDispatched(RefreshPullRequestJob::class, fn (RefreshPullRequestJob $job): bool => $job->queue === 'ai'
            && $job->stackId === $fixture['stack']->id
            && $job->owner === 'acme'
            && $job->repo === 'web'
            && $job->number === 12);
        Http::assertNothingSent();
    });

    it('queues a refresh for each pull request attached', function (): void {
        $fixture = attachPullRequestFixture(withToken: true);

        attachPullRequestUrl($fixture, 'https://github.com/acme/web/pull/12');
        attachPullRequestUrl($fixture, 'https://github.com/acme/web/pull/13');

        Bus::assertDispatchedTimes(RefreshPullRequestJob::class, 2);
    });

    it('attaches without status or a refresh when the stored token cannot be decrypted', function (): void {
        $fixture = attachPullRequestFixture(withToken: true);
        DB::table('stack_github_settings')->where('stack_id', $fixture['stack']->id)->update(['token' => 'not-encrypted']);

        $result = attachPullRequestUrl($fixture, 'https://github.com/acme/web/pull/12');

        expect($result->status_available)->toBeFalse()
            ->and($fixture['task']->pullRequests()->count())->toBe(1);
        Bus::assertNotDispatched(RefreshPullRequestJob::class);
    });
});

describe('DetachPullRequest action', function (): void {
    it('removes only that pull request from the task', function (): void {
        $fixture = attachPullRequestFixture();
        $detached = TaskPullRequest::factory()->create(['task_id' => $fixture['task']->id]);
        $kept = TaskPullRequest::factory()->create(['task_id' => $fixture['task']->id]);

        app(DetachPullRequest::class)->handle($fixture['task'], $detached);

        expect(TaskPullRequest::query()->whereKey($detached->id)->exists())->toBeFalse()
            ->and(TaskPullRequest::query()->whereKey($kept->id)->exists())->toBeTrue();

        Http::assertNothingSent();
    });
});
