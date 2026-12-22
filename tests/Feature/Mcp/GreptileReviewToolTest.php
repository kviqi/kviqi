<?php

use App\Mcp\Servers\AgentGatewayServer;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\RequestGreptileReview;
use App\Models\StackGreptileSetting;
use App\Models\Task;
use App\Models\TaskPullRequest;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();
    fakeGreptileReviewRequest();
});

/**
 * Give the fixture's stack a Greptile key and the task pull request acme/`$repo`#`$number`.
 *
 * @param  array<string, mixed>  $fixture
 */
function greptileToolPullRequest(array $fixture, Task $task, int $number = 12, string $repo = 'web'): TaskPullRequest
{
    StackGreptileSetting::query()->firstOrCreate(
        ['stack_id' => $fixture['stack']->id],
        StackGreptileSetting::factory()->withKey()->raw(['stack_id' => $fixture['stack']->id]),
    );

    return TaskPullRequest::factory()->create([
        'task_id' => $task->id,
        'owner' => 'acme',
        'repo' => $repo,
        'number' => $number,
        'url' => "https://github.com/acme/{$repo}/pull/{$number}",
    ]);
}

describe('request_greptile_review on the agent gateway', function (): void {
    it('sends the only pull request on the run\'s own task', function (): void {
        $fixture = agentGatewayFixture();
        $pullRequest = greptileToolPullRequest($fixture, $fixture['task']);

        AgentGatewayServer::tool(RequestGreptileReview::class, ['task' => $fixture['task']->public_id])
            ->assertOk()
            ->assertStructuredContentPath('public_id', $pullRequest->public_id)
            ->assertStructuredContentPath('greptile_review.status', 'reviewing');
    });

    it('asks which pull request when the task has several, and takes its number', function (): void {
        $fixture = agentGatewayFixture();
        $first = greptileToolPullRequest($fixture, $fixture['task']);
        $second = greptileToolPullRequest($fixture, $fixture['task'], 13);

        AgentGatewayServer::tool(RequestGreptileReview::class, ['task' => $fixture['task']->public_id])
            ->assertHasErrors(["{$first->url} ({$first->public_id}), {$second->url} ({$second->public_id})"]);

        AgentGatewayServer::tool(RequestGreptileReview::class, ['task' => $fixture['task']->public_id, 'pull_request' => '#13'])
            ->assertOk()
            ->assertStructuredContentPath('public_id', $second->public_id);
    });

    it('refuses a number that several of the task\'s pull requests have, and takes a URL or id', function (string $referenceKey): void {
        $fixture = agentGatewayFixture();
        $web = greptileToolPullRequest($fixture, $fixture['task']);
        $api = greptileToolPullRequest($fixture, $fixture['task'], repo: 'api');

        AgentGatewayServer::tool(RequestGreptileReview::class, ['task' => $fixture['task']->public_id, 'pull_request' => '#12'])
            ->assertHasErrors(["{$web->url} ({$web->public_id}), {$api->url} ({$api->public_id})"]);
        Http::assertNothingSent();

        AgentGatewayServer::tool(RequestGreptileReview::class, ['task' => $fixture['task']->public_id, 'pull_request' => $api->getAttribute($referenceKey)])
            ->assertOk()
            ->assertStructuredContentPath('public_id', $api->public_id);
    })->with(['url', 'public_id']);

    it('refuses a task the run would only propose changes on', function (): void {
        $fixture = agentGatewayFixture();
        gatewayRunInDirectConversation($fixture);
        $otherTask = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        greptileToolPullRequest($fixture, $otherTask);

        AgentGatewayServer::tool(RequestGreptileReview::class, ['task' => $otherTask->public_id])
            ->assertHasErrors(['only ask Greptile to review pull requests on your own task']);

        Http::assertNothingSent();
    });

    it('refuses a task in another stack', function (): void {
        $fixture = agentGatewayFixture();
        $other = taskFixture();
        $otherTask = Task::factory()->for($other['container'])->for($other['open'], 'status')->create();
        greptileToolPullRequest($other, $otherTask);

        AgentGatewayServer::tool(RequestGreptileReview::class, ['task' => $otherTask->public_id])->assertHasErrors();

        Http::assertNothingSent();
    });
});

describe('request_greptile_review on the personal server', function (): void {
    it('sends a pull request by any link to it', function (): void {
        $fixture = taskFixture();
        $task = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create();
        $pullRequest = greptileToolPullRequest($fixture, $task);

        PersonalServer::actingAs($fixture['user'])
            ->tool(RequestGreptileReview::class, ['task' => $task->public_id, 'pull_request' => 'http://www.github.com/Acme/web/pull/12/files'])
            ->assertOk()
            ->assertStructuredContentPath('public_id', $pullRequest->public_id)
            ->assertStructuredContentPath('greptile_review.status', 'reviewing');
    });

    it('refuses a task in another stack', function (): void {
        $fixture = taskFixture();
        $other = taskFixture();
        $otherTask = Task::factory()->for($other['container'])->for($other['open'], 'status')->create();
        greptileToolPullRequest($other, $otherTask);

        PersonalServer::actingAs($fixture['user'])
            ->tool(RequestGreptileReview::class, ['task' => $otherTask->public_id])
            ->assertHasErrors();

        Http::assertNothingSent();
    });
});
