<?php

use App\Actions\PullRequest\ListTaskPullRequests;
use App\Enums\GreptileReviewStatus;
use App\Jobs\RefreshPullRequestJob;
use App\Models\Stack;
use App\Models\StackGitHubSetting;
use App\Models\StackGreptileSetting;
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
 * A task in a stack with a GitHub token, unless `$withToken` is false.
 */
function listPullRequestsTask(bool $withToken = true, ?Stack $stack = null): Task
{
    $fixture = taskFixture();

    if ($stack !== null) {
        $container = secondaryTaskContainerFixture($stack);

        return Task::factory()->for($container['container'])->for($container['open'], 'status')->create();
    }

    if ($withToken) {
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
    }

    return Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
}

/**
 * @param  array<string, mixed>  $attributes
 */
function listedPullRequest(Task $task, int $number, array $attributes = []): TaskPullRequest
{
    return TaskPullRequest::factory()->create([
        'task_id' => $task->id,
        'owner' => 'acme',
        'repo' => 'web',
        'number' => $number,
        'url' => "https://github.com/acme/web/pull/{$number}",
        ...$attributes,
    ]);
}

function refreshJobsFor(int $number): int
{
    return Bus::dispatched(RefreshPullRequestJob::class, fn (RefreshPullRequestJob $job): bool => $job->number === $number)->count();
}

describe('ListTaskPullRequests action', function (): void {
    it('lists the task pull requests oldest first without status when the stack has no token', function (): void {
        $task = listPullRequestsTask(withToken: false);
        $newer = listedPullRequest($task, 2, ['created_at' => now()->subMinute()]);
        $older = TaskPullRequest::factory()->synced()->create(['task_id' => $task->id, 'created_at' => now()->subHour()]);
        TaskPullRequest::factory()->create();

        $result = app(ListTaskPullRequests::class)->handle($task);

        expect($result->pluck('public_id')->all())->toBe([$older->public_id, $newer->public_id])
            ->and($result->pluck('status_available')->all())->toBe([false, false])
            ->and($result[0]->state)->toBeNull();

        Bus::assertNotDispatched(RefreshPullRequestJob::class);
        Http::assertNothingSent();
    });

    it('queues a refresh on the ai queue only for pull requests over a minute old', function (): void {
        $task = listPullRequestsTask();
        $stackId = $task->container()->withoutGlobalScopes()->value('stack_id');
        listedPullRequest($task, 1, ['last_synced_at' => now()->subSeconds(30)]);
        listedPullRequest($task, 2, ['last_synced_at' => now()->subMinutes(2)]);
        listedPullRequest($task, 3);

        $result = app(ListTaskPullRequests::class)->handle($task);

        expect(refreshJobsFor(1))->toBe(0)
            ->and(refreshJobsFor(2))->toBe(1)
            ->and(refreshJobsFor(3))->toBe(1)
            ->and($result->pluck('status_available')->all())->toBe([true, true, false]);
        Bus::assertDispatched(RefreshPullRequestJob::class, fn (RefreshPullRequestJob $job): bool => $job->number === 2
            && $job->queue === 'ai'
            && $job->stackId === $stackId
            && $job->owner === 'acme'
            && $job->repo === 'web');
        Http::assertNothingSent();
    });

    it('queues a refresh of a pull request at most once a minute', function (): void {
        $task = listPullRequestsTask();
        listedPullRequest($task, 7, ['last_synced_at' => now()->subHour()]);

        app(ListTaskPullRequests::class)->handle($task);
        app(ListTaskPullRequests::class)->handle($task);
        expect(refreshJobsFor(7))->toBe(1);

        $this->travel(61)->seconds();
        app(ListTaskPullRequests::class)->handle($task);
        expect(refreshJobsFor(7))->toBe(2);
    });

    it('shares the once-a-minute limit across tasks in the stack, but not across stacks', function (): void {
        $task = listPullRequestsTask();
        $stack = Stack::query()->findOrFail($task->container()->withoutGlobalScopes()->value('stack_id'));
        $sameStackTask = listPullRequestsTask(stack: $stack);
        $otherStackTask = listPullRequestsTask();
        listedPullRequest($task, 9);
        listedPullRequest($sameStackTask, 9, ['owner' => 'ACME', 'repo' => 'Web']);
        listedPullRequest($otherStackTask, 9);

        app(ListTaskPullRequests::class)->handle($task);
        app(ListTaskPullRequests::class)->handle($sameStackTask);
        app(ListTaskPullRequests::class)->handle($otherStackTask);

        expect(refreshJobsFor(9))->toBe(2);
    });

    it('lists without status and queues nothing when the stored token cannot be decrypted', function (): void {
        $task = listPullRequestsTask();
        $stackId = $task->container()->withoutGlobalScopes()->value('stack_id');
        DB::table('stack_github_settings')->where('stack_id', $stackId)->update(['token' => 'not-encrypted']);
        listedPullRequest($task, 4, ['last_synced_at' => now()->subHour()]);

        $result = app(ListTaskPullRequests::class)->handle($task);

        expect($result->pluck('status_available')->all())->toBe([false]);
        Bus::assertNotDispatched(RefreshPullRequestJob::class);
    });
});

describe('ListTaskPullRequests with a Greptile key', function (): void {
    it('shows the stored Greptile review and queues a refresh without a GitHub token', function (): void {
        $task = listPullRequestsTask(withToken: false);
        $stackId = $task->container()->withoutGlobalScopes()->value('stack_id');
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $stackId]);
        listedPullRequest($task, 1, [
            'greptile_status' => GreptileReviewStatus::Completed,
            'greptile_confidence_score' => 4,
            'greptile_findings_count' => 2,
            'greptile_blocking_findings_count' => 1,
            'greptile_synced_at' => now()->subMinutes(2),
        ]);

        $result = app(ListTaskPullRequests::class)->handle($task);

        expect($result[0]->status_available)->toBeFalse()
            ->and($result[0]->greptile_review?->status)->toBe(GreptileReviewStatus::Completed)
            ->and($result[0]->greptile_review?->confidence_score)->toBe(4)
            ->and($result[0]->greptile_review?->blocking_findings_count)->toBe(1)
            ->and(refreshJobsFor(1))->toBe(1);
    });

    it('does not refresh when Greptile was read in the last minute', function (): void {
        $task = listPullRequestsTask(withToken: false);
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $task->container()->withoutGlobalScopes()->value('stack_id')]);
        listedPullRequest($task, 1, ['greptile_synced_at' => now()->subSeconds(30)]);

        app(ListTaskPullRequests::class)->handle($task);

        expect(refreshJobsFor(1))->toBe(0);
    });

    it('hides the Greptile review when the stack has no Greptile key', function (): void {
        $task = listPullRequestsTask();
        listedPullRequest($task, 1, [
            'greptile_status' => GreptileReviewStatus::Completed,
            'greptile_synced_at' => now(),
        ]);

        expect(app(ListTaskPullRequests::class)->handle($task)[0]->greptile_review)->toBeNull();
    });

    it('has no Greptile review before Greptile was asked', function (): void {
        $task = listPullRequestsTask();
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $task->container()->withoutGlobalScopes()->value('stack_id')]);
        listedPullRequest($task, 1);

        expect(app(ListTaskPullRequests::class)->handle($task)[0]->greptile_review)->toBeNull();
    });
});
