<?php

use App\Enums\AgentKind;
use App\Enums\AgentRunStatus;
use App\Enums\PullRequestState;
use App\Models\AiRepository;
use App\Models\TaskComment;
use App\Models\TaskPullRequest;

/**
 * A pull request on the fixture's task, on the fixture's acme/web repository unless the
 * attributes say otherwise.
 *
 * @param  array<string, mixed>  $fixture
 * @param  array<string, mixed>  $attributes
 */
function reviewPullRequest(array $fixture, int $number, array $attributes = []): TaskPullRequest
{
    return TaskPullRequest::factory()->create([
        'task_id' => $fixture['task']->id,
        'repository_id' => $fixture['repository']->id,
        'url' => "https://github.com/acme/web/pull/{$number}",
        'owner' => 'acme',
        'repo' => 'web',
        'number' => $number,
        'title' => "Change {$number}",
        'state' => PullRequestState::Open,
        ...$attributes,
    ]);
}

describe('queueing a code review agent run', function (): void {
    it('reviews the task\'s latest reviewable pull request', function (): void {
        $fixture = codingAgentFixture(kind: AgentKind::CodeReview);
        reviewPullRequest($fixture, 41);
        reviewPullRequest($fixture, 42, ['state' => PullRequestState::Draft]);

        $run = startCodingRun($fixture);

        expect($run->repository_id)->toBe($fixture['repository']->id)
            ->and($run->pull_request_url)->toBe('https://github.com/acme/web/pull/42')
            ->and($run->context_snapshot['repository'])->toBe([
                'public_id' => $fixture['repository']->public_id,
                'name' => 'acme/web',
                'clone_url' => 'https://github.com/acme/web.git',
                'default_branch' => 'develop',
                'setup_commands' => ['composer install'],
                'test_commands' => ['php artisan test'],
            ])
            ->and($run->context_snapshot['pull_request'])->toBe([
                'number' => 42,
                'url' => 'https://github.com/acme/web/pull/42',
                'title' => 'Change 42',
            ])
            ->and($run->context_snapshot)->not->toHaveKey('branch');
    });

    it('skips closed and merged pull requests and counts one with an unknown state', function (): void {
        $fixture = codingAgentFixture(kind: AgentKind::CodeReview);
        reviewPullRequest($fixture, 41, ['state' => null]);
        reviewPullRequest($fixture, 42, ['state' => PullRequestState::Closed]);
        reviewPullRequest($fixture, 43, ['state' => PullRequestState::Merged]);

        $run = startCodingRun($fixture);

        expect($run->pull_request_url)->toBe('https://github.com/acme/web/pull/41')
            ->and($run->context_snapshot['pull_request']['number'])->toBe(41);
    });

    it('skips a pull request that is not on one of the stack\'s repositories', function (): void {
        $fixture = codingAgentFixture(kind: AgentKind::CodeReview);
        reviewPullRequest($fixture, 41);
        reviewPullRequest($fixture, 42, ['repository_id' => null]);
        reviewPullRequest($fixture, 43, ['repository_id' => AiRepository::factory()->create()->id]);

        $run = startCodingRun($fixture);

        expect($run->repository_id)->toBe($fixture['repository']->id)
            ->and($run->pull_request_url)->toBe('https://github.com/acme/web/pull/41');
    });

    it('runs without a pull request when the task has none it can review', function (): void {
        $fixture = codingAgentFixture(kind: AgentKind::CodeReview);
        reviewPullRequest($fixture, 41, ['state' => PullRequestState::Merged]);

        $run = startCodingRun($fixture);

        expect($run->repository_id)->toBeNull()
            ->and($run->pull_request_url)->toBeNull()
            ->and($run->context_snapshot)->not->toHaveKeys(['repository', 'pull_request', 'branch']);
    });
});

describe('finishing a code review agent run', function (): void {
    it('keeps the reviewed pull request and links it in the result', function (): void {
        $fixture = codingAgentFixture(kind: AgentKind::CodeReview);
        reviewPullRequest($fixture, 42);
        $run = startCodingRun($fixture);

        finishRun($fixture, AgentRunStatus::Succeeded, 'Looks good, one naming nit.');

        expect($run->fresh()->pull_request_url)->toBe('https://github.com/acme/web/pull/42');
        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->where('user_id', $fixture['agent']->user_id)->sole()->body)
            ->toEndWith('Pull request: https://github.com/acme/web/pull/42');
    });
});
