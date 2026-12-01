<?php

use App\Jobs\RefreshPullRequestJob;
use App\Models\StackGitHubSetting;
use App\Models\Task;
use App\Models\TaskPullRequest;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    Http::preventStrayRequests();
    Bus::fake([RefreshPullRequestJob::class]);
});

/**
 * A task in a container the plain member is invited to, in a stack with a GitHub token.
 *
 * @return array<string, mixed>
 */
function pullRequestAccessFixture(): array
{
    $fixture = taskFixture();
    $fixture['member'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['container']->users()->attach($fixture['member']);
    $fixture['task'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
    StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);

    return $fixture;
}

dataset('pull request outsiders', [
    'a member not invited to the container' => [fn (array $fixture): User => User::factory()->create(['stack_id' => $fixture['stack']->id])],
    'an admin of another stack' => [fn (array $fixture): User => stackFixture()['admin']],
]);

describe('task pull requests over the API', function (): void {
    it('lets a member who can see the task attach, list and detach a pull request', function (): void {
        $fixture = pullRequestAccessFixture();
        Sanctum::actingAs($fixture['member'], ['*']);

        $publicId = $this->postJson(route('api.tasks.pull-requests.store', $fixture['task']), ['url' => 'https://github.com/acme/web/pull/12/files'])
            ->assertSuccessful()
            ->assertJsonPath('url', 'https://github.com/acme/web/pull/12')
            ->assertJsonPath('status_available', false)
            ->json('public_id');
        Bus::assertDispatched(RefreshPullRequestJob::class);

        $listed = $this->getJson(route('api.tasks.pull-requests.index', $fixture['task']))
            ->assertSuccessful()
            ->assertJsonCount(1)
            ->assertJsonPath('0.public_id', $publicId);
        expect($listed->getContent())->not->toContain('github_pat_test_token');

        $this->deleteJson(route('api.tasks.pull-requests.destroy', [$fixture['task'], $publicId]))->assertNoContent();

        expect($fixture['task']->pullRequests()->exists())->toBeFalse();
    });

    it('answers 422 for a link that is not a pull request, or one already on the task', function (): void {
        $fixture = pullRequestAccessFixture();
        TaskPullRequest::factory()->create(['task_id' => $fixture['task']->id, 'owner' => 'acme', 'repo' => 'web', 'number' => 12]);
        Sanctum::actingAs($fixture['member'], ['*']);

        $this->postJson(route('api.tasks.pull-requests.store', $fixture['task']), ['url' => 'https://gitlab.com/acme/web/pull/12'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('url');
        $this->postJson(route('api.tasks.pull-requests.store', $fixture['task']), ['url' => 'https://github.com/Acme/web/pull/12'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('url');

        expect($fixture['task']->pullRequests()->count())->toBe(1);
        Http::assertNothingSent();
    });

    it('hides the task pull requests from people who cannot see the task', function (Closure $outsider): void {
        $fixture = pullRequestAccessFixture();
        $pullRequest = TaskPullRequest::factory()->create(['task_id' => $fixture['task']->id]);
        Sanctum::actingAs($outsider($fixture), ['*']);

        $this->getJson(route('api.tasks.pull-requests.index', $fixture['task']))->assertNotFound();
        $this->postJson(route('api.tasks.pull-requests.store', $fixture['task']), ['url' => 'https://github.com/acme/web/pull/99'])->assertNotFound();
        $this->deleteJson(route('api.tasks.pull-requests.destroy', [$fixture['task'], $pullRequest]))->assertNotFound();

        expect($fixture['task']->pullRequests()->pluck('id')->all())->toBe([$pullRequest->id]);
        Http::assertNothingSent();
    })->with('pull request outsiders');

    it('answers 404 when the pull request belongs to another task', function (): void {
        $fixture = pullRequestAccessFixture();
        $otherTask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $otherPullRequest = TaskPullRequest::factory()->create(['task_id' => $otherTask->id]);
        Sanctum::actingAs($fixture['member'], ['*']);

        $this->deleteJson(route('api.tasks.pull-requests.destroy', [$fixture['task'], $otherPullRequest]))->assertNotFound();

        expect(TaskPullRequest::query()->whereKey($otherPullRequest->id)->exists())->toBeTrue();
    });

    it('answers 404 when the pull request is on a task the person cannot see', function (): void {
        $fixture = pullRequestAccessFixture();
        $hiddenContainer = secondaryTaskContainerFixture($fixture['stack']);
        $hiddenTask = Task::factory()->for($hiddenContainer['container'])->for($hiddenContainer['open'], 'status')->create();
        $hiddenPullRequest = TaskPullRequest::factory()->create(['task_id' => $hiddenTask->id]);
        Sanctum::actingAs($fixture['member'], ['*']);

        $this->deleteJson(route('api.tasks.pull-requests.destroy', [$fixture['task'], $hiddenPullRequest]))->assertNotFound();

        expect(TaskPullRequest::query()->whereKey($hiddenPullRequest->id)->exists())->toBeTrue();
    });

    it('limits attaching to 30 a minute', function (): void {
        $fixture = pullRequestAccessFixture();
        Sanctum::actingAs($fixture['member'], ['*']);

        foreach (range(1, 30) as $number) {
            $this->postJson(route('api.tasks.pull-requests.store', $fixture['task']), ['url' => "https://github.com/acme/web/pull/{$number}"])->assertSuccessful();
        }

        $this->postJson(route('api.tasks.pull-requests.store', $fixture['task']), ['url' => 'https://github.com/acme/web/pull/31'])->assertTooManyRequests();

        expect($fixture['task']->pullRequests()->count())->toBe(30);
    });

    it('lists pull requests when the stored token cannot be decrypted', function (): void {
        $fixture = pullRequestAccessFixture();
        DB::table('stack_github_settings')->where('stack_id', $fixture['stack']->id)->update(['token' => 'not-encrypted']);
        TaskPullRequest::factory()->synced()->create(['task_id' => $fixture['task']->id]);
        Sanctum::actingAs($fixture['member'], ['*']);

        $this->getJson(route('api.tasks.pull-requests.index', $fixture['task']))
            ->assertSuccessful()
            ->assertJsonPath('0.status_available', false);
        $this->postJson(route('api.tasks.pull-requests.store', $fixture['task']), ['url' => 'https://github.com/acme/web/pull/12'])
            ->assertSuccessful()
            ->assertJsonPath('status_available', false);
        Bus::assertNotDispatched(RefreshPullRequestJob::class);
    });

    it('requires a signed-in user', function (): void {
        $fixture = pullRequestAccessFixture();

        $this->getJson(route('api.tasks.pull-requests.index', $fixture['task']))->assertUnauthorized();
    });
});

describe('task pull requests on the web', function (): void {
    it('lets a member attach and detach from the task sheet', function (): void {
        $fixture = pullRequestAccessFixture();

        $publicId = $this->actingAs($fixture['member'])
            ->postJson(route('tasks.pull-requests.store', $fixture['task']), ['url' => 'https://github.com/acme/web/pull/12'])
            ->assertSuccessful()
            ->assertJsonPath('status_available', false)
            ->json('public_id');

        $this->actingAs($fixture['member'])
            ->getJson(route('tasks.pull-requests.index', $fixture['task']))
            ->assertSuccessful()
            ->assertJsonPath('0.public_id', $publicId);

        $this->actingAs($fixture['member'])
            ->deleteJson(route('tasks.pull-requests.destroy', [$fixture['task'], $publicId]))
            ->assertNoContent();

        expect($fixture['task']->pullRequests()->exists())->toBeFalse();
    });

    it('limits attaching to 30 a minute', function (): void {
        $fixture = pullRequestAccessFixture();
        $this->actingAs($fixture['member']);

        foreach (range(1, 30) as $number) {
            $this->postJson(route('tasks.pull-requests.store', $fixture['task']), ['url' => "https://github.com/acme/web/pull/{$number}"]);
        }

        $this->postJson(route('tasks.pull-requests.store', $fixture['task']), ['url' => 'https://github.com/acme/web/pull/31'])->assertTooManyRequests();
    });

    it('hides the task from people who cannot see it', function (Closure $outsider): void {
        $fixture = pullRequestAccessFixture();

        $this->actingAs($outsider($fixture))
            ->postJson(route('tasks.pull-requests.store', $fixture['task']), ['url' => 'https://github.com/acme/web/pull/12'])
            ->assertNotFound();

        expect($fixture['task']->pullRequests()->exists())->toBeFalse();
    })->with('pull request outsiders');
});
