<?php

use App\Actions\Conversation\Data\ReplyToConversationData;
use App\Actions\Conversation\ReplyToConversation;
use App\Actions\PullRequest\AttachAgentPullRequest;
use App\Enums\AgentRunStatus;
use App\Events\StackWorkspaceChanged;
use App\Jobs\RefreshPullRequestJob;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\StackGitHubSetting;
use App\Models\TaskComment;
use App\Models\TaskPullRequest;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();
    Bus::fake([RefreshPullRequestJob::class]);
});

/**
 * The runtime claims the agent's queued run and reports it finished with a pull request.
 *
 * @param  array<string, mixed>  $fixture
 */
function finishWithPullRequest(array $fixture, ?string $url, AgentRunStatus $state = AgentRunStatus::Succeeded, string $summary = 'I fixed the login page.'): void
{
    syncAgentRuntime($fixture, attempts: [[
        'attempt' => syncAgentRuntime($fixture)->claims[0]->attempt,
        'state' => $state->value,
        'summary' => $summary,
        'pull_request_url' => $url,
    ]]);
}

/**
 * @param  array<string, mixed>  $fixture
 */
function agentResultComment(array $fixture): TaskComment
{
    return TaskComment::query()->where('task_id', $fixture['task']->id)->where('user_id', $fixture['agent']->user_id)->sole();
}

describe('AttachAgentPullRequest action, through a runtime report', function (): void {
    it('attaches the run\'s pull request to the task as the agent and links it in the result', function (): void {
        $fixture = codingAgentFixture();
        $run = startCodingRun($fixture);
        Event::fake([StackWorkspaceChanged::class]);

        finishWithPullRequest($fixture, 'https://github.com/ACME/Web/pull/42/files');

        expect(TaskPullRequest::query()->where('task_id', $fixture['task']->id)->sole())
            ->url->toBe('https://github.com/ACME/Web/pull/42')
            ->number->toBe(42)
            ->attached_by->toBe($fixture['agent']->user_id)
            ->run_id->toBe($run->id)
            ->repository_id->toBe($fixture['repository']->id)
            ->head_branch->toBe('kviqi/'.$fixture['task']->public_id);
        expect($run->fresh()->pull_request_url)->toBe('https://github.com/ACME/Web/pull/42');
        expect(agentResultComment($fixture)->body)
            ->toBe("I fixed the login page.\n\nPull request: https://github.com/ACME/Web/pull/42");
        Event::assertDispatched(StackWorkspaceChanged::class, fn (StackWorkspaceChanged $event): bool => $event->subject === 'task_pull_requests'
            && $event->publicId === $fixture['task']->public_id);
        Bus::assertNotDispatched(RefreshPullRequestJob::class);
    });

    it('queues a status refresh on the ai queue when the stack has a GitHub token', function (): void {
        $fixture = codingAgentFixture();
        StackGitHubSetting::factory()->withToken()->create(['stack_id' => $fixture['stack']->id]);
        startCodingRun($fixture);

        finishWithPullRequest($fixture, 'https://github.com/acme/web/pull/42');

        Bus::assertDispatchedTimes(RefreshPullRequestJob::class, 1);
        Bus::assertDispatched(RefreshPullRequestJob::class, fn (RefreshPullRequestJob $job): bool => $job->queue === 'ai'
            && $job->stackId === $fixture['stack']->id
            && $job->number === 42);
        Http::assertNothingSent();
    });

    it('ignores a pull request it cannot trust and still posts the result', function (string $url): void {
        $fixture = codingAgentFixture();
        $run = startCodingRun($fixture);

        finishWithPullRequest($fixture, $url);

        expect($fixture['task']->pullRequests()->exists())->toBeFalse()
            ->and($run->fresh()->pull_request_url)->toBeNull()
            ->and(agentResultComment($fixture)->body)->toBe('I fixed the login page.');
    })->with([
        'another repository' => 'https://github.com/acme/api/pull/42',
        'another owner' => 'https://github.com/evil/web/pull/42',
        'not a pull request link' => 'https://github.com/acme/web/issues/42',
    ]);

    it('ignores a pull request from a run without a repository', function (): void {
        $fixture = codingAgentFixture(withRepository: false);
        startCodingRun($fixture);

        finishWithPullRequest($fixture, 'https://github.com/acme/web/pull/42');

        expect($fixture['task']->pullRequests()->exists())->toBeFalse();
    });

    it('ignores a pull request reported by a run that failed', function (): void {
        $fixture = codingAgentFixture();
        startCodingRun($fixture);

        finishWithPullRequest($fixture, 'https://github.com/acme/web/pull/42', AgentRunStatus::Failed);

        expect($fixture['task']->pullRequests()->exists())->toBeFalse()
            ->and(agentResultComment($fixture)->body)->not->toContain('Pull request:');
    });

    it('gives a pull request a person already attached the run, and keeps who attached it', function (): void {
        $fixture = codingAgentFixture();
        $attachedByPerson = TaskPullRequest::factory()->create([
            'task_id' => $fixture['task']->id,
            'url' => 'https://github.com/acme/web/pull/42',
            'owner' => 'acme',
            'repo' => 'web',
            'number' => 42,
            'attached_by' => $fixture['user']->id,
        ]);
        $run = startCodingRun($fixture);

        finishWithPullRequest($fixture, 'https://github.com/acme/web/pull/42');

        expect($fixture['task']->pullRequests()->sole())
            ->id->toBe($attachedByPerson->id)
            ->run_id->toBe($run->id)
            ->attached_by->toBe($fixture['user']->id);
        expect(agentResultComment($fixture)->body)->toEndWith('Pull request: https://github.com/acme/web/pull/42');
    });

    it('keeps the first run on a pull request a later run updates and links it in both results', function (): void {
        $fixture = codingAgentFixture();
        $first = startCodingRun($fixture);
        finishWithPullRequest($fixture, 'https://github.com/acme/web/pull/42');
        $second = startCodingRun($fixture);

        finishWithPullRequest($fixture, 'https://github.com/acme/web/pull/42', summary: 'I fixed the review comments.');

        expect($fixture['task']->pullRequests()->sole())
            ->run_id->toBe($first->id)
            ->attached_by->toBe($fixture['agent']->user_id);
        expect($second->fresh()->pull_request_url)->toBe('https://github.com/acme/web/pull/42');
        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->latest('id')->first()->body)
            ->toBe("I fixed the review comments.\n\nPull request: https://github.com/acme/web/pull/42");
    });

    it('does not fail the daemon\'s sync when attaching goes wrong', function (): void {
        $fixture = codingAgentFixture();
        $run = startCodingRun($fixture);
        $this->mock(AttachAgentPullRequest::class)->shouldReceive('handle')->andThrow(new RuntimeException('boom'));

        finishWithPullRequest($fixture, 'https://github.com/acme/web/pull/42');

        expect($run->fresh()->status)->toBe(AgentRunStatus::Succeeded)
            ->and(agentResultComment($fixture)->body)->toBe('I fixed the login page.');
    });

    it('shortens a long summary so the link still fits in the comment', function (): void {
        $fixture = codingAgentFixture();
        startCodingRun($fixture);

        finishWithPullRequest($fixture, 'https://github.com/acme/web/pull/42', summary: str_repeat('x', 10000));

        $body = agentResultComment($fixture)->body;
        expect(mb_strlen($body))->toBe(10000)
            ->and($body)->toEndWith("x\n\nPull request: https://github.com/acme/web/pull/42");
    });

    it('links the pull request in the conversation the run answers', function (): void {
        $fixture = codingAgentFixture();
        $agentUser = $fixture['agent']->user;
        $conversation = Conversation::factory()->between($fixture['user'], $agentUser)->create();
        ConversationMessage::factory()->from($agentUser, $conversation)->question()->create(['task_id' => $fixture['task']->id]);
        app(ReplyToConversation::class)->handle($fixture['user'], $conversation, ReplyToConversationData::from(['body' => 'Go ahead.']));
        $run = AiRun::query()->where('conversation_id', $conversation->id)->sole();

        finishWithPullRequest($fixture, 'https://github.com/acme/web/pull/42');

        expect($fixture['task']->pullRequests()->sole()->run_id)->toBe($run->id);
        expect(ConversationMessage::query()->where('run_id', $run->id)->sole()->body)
            ->toBe("I fixed the login page.\n\nPull request: https://github.com/acme/web/pull/42");
    });
});
