<?php

use App\Actions\GitHubIssueTrigger\CreateGitHubIssueTrigger;
use App\Actions\GitHubIssueTrigger\Data\CreateGitHubIssueTriggerData;
use App\Actions\GitHubIssueTrigger\HandleGitHubIssueWebhook;
use App\Enums\AgentKind;
use App\Enums\AgentRunPurpose;
use App\Enums\AgentRunStatus;
use App\Enums\GitHubIssueTriggerOutcome;
use App\Enums\PullRequestState;
use App\Models\AiAgent;
use App\Models\AiRepository;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\Container;
use App\Models\ContainerRepository;
use App\Models\GitHubIssueTrigger;
use App\Models\GitHubIssueTriggerEvent;
use App\Models\SprintSeries;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskPullRequest;

/**
 * @return array<string, mixed>
 */
function issueWebhookFixture(int $maxRunsPerHour = 10, bool $enabled = true): array
{
    $fixture = codingAgentFixture();
    $fixture['done']->update(['sort_order' => 4]);
    $fixture['in_progress'] = Status::factory()->for($fixture['set'])->active()->create(['key' => 'in_progress', 'name' => 'In progress', 'sort_order' => 1]);
    $fixture['ready'] = Status::factory()->for($fixture['set'])->active()->create(['key' => 'ready', 'name' => 'Ready for review', 'sort_order' => 2]);
    $fixture['testing'] = Status::factory()->for($fixture['set'])->active()->create(['key' => 'testing', 'name' => 'Testing', 'sort_order' => 3]);

    $fixture['karl'] = $fixture['agent'];
    $fixture['karl']->update(['name' => 'Karl Koder', 'plan_first' => true]);

    $fixture['rune'] = AiAgent::factory()->ownedBy($fixture['user'], $fixture['karl']->runtime)->create([
        'kind' => AgentKind::CodeReview,
        'name' => 'Rune Reviewer',
    ]);

    saveAgentLanes($fixture, $fixture['karl'], [
        'listen_status_key' => 'in_progress',
        'only_when_assigned' => true,
        'start_status_key' => 'in_progress',
        'done_status_key' => 'ready',
    ]);
    saveAgentLanes($fixture, $fixture['rune'], [
        'listen_status_key' => 'ready',
        'done_status_key' => 'testing',
        'changes_status_key' => 'in_progress',
    ]);

    $created = app(CreateGitHubIssueTrigger::class)->handle(
        $fixture['user'],
        CreateGitHubIssueTriggerData::from([
            'repository_public_id' => $fixture['repository']->public_id,
            'container_public_id' => $fixture['container']->public_id,
            'agent_public_id' => $fixture['karl']->public_id,
            'label' => 'kviqi',
            'max_runs_per_hour' => $maxRunsPerHour,
            'enabled' => $enabled,
        ]),
    );

    $fixture['trigger'] = GitHubIssueTrigger::query()->withoutGlobalScope('stack')->where('public_id', $created->trigger->public_id)->sole();
    $fixture['secret'] = $created->webhook_secret;
    $fixture['repository'] = $fixture['repository']->fresh();

    return $fixture;
}

/**
 * @return array<string, mixed>
 */
function githubIssueLabeledPayload(
    string $repoName = 'acme/web',
    int $issueId = 9001,
    int $issueNumber = 42,
    string $label = 'kviqi',
    string $title = 'Fix export button alignment',
    string $body = 'The export card text is misaligned on narrow screens.',
    string $action = 'labeled',
    string $state = 'open',
): array {
    return [
        'action' => $action,
        'label' => ['name' => $label],
        'repository' => ['full_name' => $repoName],
        'issue' => [
            'id' => $issueId,
            'number' => $issueNumber,
            'title' => $title,
            'body' => $body,
            'state' => $state,
            'html_url' => "https://github.com/{$repoName}/issues/{$issueNumber}",
            'user' => ['login' => 'morten-from'],
        ],
    ];
}

describe('HandleGitHubIssueWebhook signature verification', function (): void {
    it('verifies HMAC-SHA256 signatures and rejects invalid or missing ones', function (): void {
        $fixture = issueWebhookFixture();
        $rawBody = json_encode(githubIssueLabeledPayload(), JSON_THROW_ON_ERROR);
        $validSignature = 'sha256='.hash_hmac('sha256', $rawBody, $fixture['secret']);

        $handler = app(HandleGitHubIssueWebhook::class);

        expect($handler->verifyAndFindRepository($fixture['repository']->public_id, $rawBody, $validSignature)?->id)
            ->toBe($fixture['repository']->id)
            ->and($handler->verifyAndFindRepository($fixture['repository']->public_id, $rawBody, 'sha256=deadbeef'))->toBeNull()
            ->and($handler->verifyAndFindRepository($fixture['repository']->public_id, $rawBody, null))->toBeNull()
            ->and($handler->verifyAndFindRepository('unknown000', $rawBody, $validSignature))->toBeNull();
    });
});

describe('HandleGitHubIssueWebhook action', function (): void {
    it('responds pong to ping and ignores unrelated events, actions, pull requests, closed issues, and other labels', function (): void {
        $fixture = issueWebhookFixture();
        $handler = app(HandleGitHubIssueWebhook::class);
        $repo = $fixture['repository'];

        expect($handler->handle($repo, 'ping', [])->status)->toBe('pong')
            ->and($handler->handle($repo, 'push', [])->status)->toBe('ignored')
            ->and($handler->handle($repo, 'issues', githubIssueLabeledPayload(repoName: $repo->name, action: 'opened'))->status)->toBe('ignored')
            ->and($handler->handle($repo, 'issues', githubIssueLabeledPayload(repoName: $repo->name, state: 'closed'))->status)->toBe('ignored')
            ->and($handler->handle($repo, 'issues', githubIssueLabeledPayload(repoName: $repo->name, label: 'documentation'))->status)->toBe('ignored')
            ->and($handler->handle($repo, 'issues', githubIssueLabeledPayload(repoName: 'other/repo'))->status)->toBe('ignored');

        $prPayload = githubIssueLabeledPayload(repoName: $repo->name);
        $prPayload['issue']['pull_request'] = ['url' => 'https://api.github.com/repos/acme/web/pulls/42'];
        expect($handler->handle($repo, 'issues', $prPayload)->status)->toBe('ignored');

        expect(GitHubIssueTriggerEvent::query()->withoutGlobalScope('stack')->where('trigger_id', $fixture['trigger']->id)->count())->toBe(0);
    });

    it('creates a task, assigns the agent, and starts a work run immediately even when plan_first is on', function (): void {
        $fixture = issueWebhookFixture();
        $repo = $fixture['repository'];

        $result = app(HandleGitHubIssueWebhook::class)->handle(
            $repo,
            'issues',
            githubIssueLabeledPayload(repoName: $repo->name, issueId: 10042, issueNumber: 42, label: 'KVIQI'),
            'delivery-1',
        );

        expect($result->ok)->toBeTrue()
            ->and($result->status)->toBe('started')
            ->and($result->outcome)->toBe(GitHubIssueTriggerOutcome::Started)
            ->and($result->task_public_id)->not->toBeNull()
            ->and($result->run_public_id)->not->toBeNull();

        $task = Task::query()->where('public_id', $result->task_public_id)->sole();
        expect($task->container_id)->toBe($fixture['container']->id)
            ->and($task->title)->toBe('Fix export button alignment')
            ->and($task->description)->toContain("https://github.com/{$repo->name}/issues/42")
            ->and($task->description)->toContain('The export card text is misaligned')
            ->and($task->assignees()->pluck('users.id')->all())->toBe([$fixture['karl']->user_id]);

        $run = AiRun::query()->withoutGlobalScope('stack')->where('public_id', $result->run_public_id)->sole();
        expect($run->agent_id)->toBe($fixture['karl']->id)
            ->and($run->task_id)->toBe($task->id)
            ->and($run->repository_id)->toBe($repo->id)
            ->and($run->requested_by)->toBe($fixture['user']->id)
            ->and($run->routine_id)->toBeNull()
            ->and($run->purpose)->toBe(AgentRunPurpose::Work)
            ->and($run->status)->toBe(AgentRunStatus::Queued)
            ->and($run->prompt)->toContain('Closes #42');
    });

    it('deduplicates repeated label events for the same GitHub issue', function (): void {
        $fixture = issueWebhookFixture();
        $repo = $fixture['repository'];
        $handler = app(HandleGitHubIssueWebhook::class);
        $payload = githubIssueLabeledPayload(repoName: $repo->name, issueId: 20001, issueNumber: 55);

        $first = $handler->handle($repo, 'issues', $payload, 'delivery-a');
        $second = $handler->handle($repo, 'issues', $payload, 'delivery-b');

        expect($first->outcome)->toBe(GitHubIssueTriggerOutcome::Started)
            ->and($second->status)->toBe('skipped')
            ->and($second->outcome)->toBe(GitHubIssueTriggerOutcome::SkippedDuplicate);

        $events = GitHubIssueTriggerEvent::query()->withoutGlobalScope('stack')->where('trigger_id', $fixture['trigger']->id)->orderBy('id')->get();
        expect($events)->toHaveCount(2)
            ->and($events[0]->dedupe_key)->toBe("{$fixture['trigger']->id}:20001")
            ->and($events[1]->dedupe_key)->toBeNull();
    });

    it('enforces the hourly rate limit and allows skipped issues once the window passes', function (): void {
        $fixture = issueWebhookFixture(maxRunsPerHour: 2);
        $repo = $fixture['repository'];
        $handler = app(HandleGitHubIssueWebhook::class);

        $first = $handler->handle($repo, 'issues', githubIssueLabeledPayload(repoName: $repo->name, issueId: 30001, issueNumber: 1));
        $second = $handler->handle($repo, 'issues', githubIssueLabeledPayload(repoName: $repo->name, issueId: 30002, issueNumber: 2));
        $thirdBlocked = $handler->handle($repo, 'issues', githubIssueLabeledPayload(repoName: $repo->name, issueId: 30003, issueNumber: 3));

        expect($first->outcome)->toBe(GitHubIssueTriggerOutcome::Started)
            ->and($second->outcome)->toBe(GitHubIssueTriggerOutcome::Started)
            ->and($thirdBlocked->outcome)->toBe(GitHubIssueTriggerOutcome::SkippedRateLimited);

        $this->travel(61)->minutes();

        $thirdAllowed = $handler->handle($repo, 'issues', githubIssueLabeledPayload(repoName: $repo->name, issueId: 30003, issueNumber: 3));

        expect($thirdAllowed->outcome)->toBe(GitHubIssueTriggerOutcome::Started);
    });

    it('skips and logs when the trigger is paused, the agent is inactive, or the container is unlinked', function (): void {
        $fixture = issueWebhookFixture(enabled: false);
        $repo = $fixture['repository'];
        $handler = app(HandleGitHubIssueWebhook::class);

        $paused = $handler->handle($repo, 'issues', githubIssueLabeledPayload(repoName: $repo->name, issueId: 40001, issueNumber: 10));
        expect($paused->outcome)->toBe(GitHubIssueTriggerOutcome::SkippedDisabled);

        $fixture['trigger']->update(['enabled' => true]);
        $fixture['karl']->update(['active' => false]);

        $noAgent = $handler->handle($repo, 'issues', githubIssueLabeledPayload(repoName: $repo->name, issueId: 40002, issueNumber: 11));
        expect($noAgent->outcome)->toBe(GitHubIssueTriggerOutcome::SkippedAgentUnavailable);

        $fixture['karl']->update(['active' => true]);
        ContainerRepository::query()->where('container_id', $fixture['container']->id)->delete();

        $unlinked = $handler->handle($repo, 'issues', githubIssueLabeledPayload(repoName: $repo->name, issueId: 40003, issueNumber: 12));
        expect($unlinked->outcome)->toBe(GitHubIssueTriggerOutcome::SkippedContainerUnavailable);
    });

    it('skips when the trigger container resolves to a different repository in its sprint series', function (): void {
        $fixture = issueWebhookFixture();
        $repo = $fixture['repository'];
        $otherRepo = AiRepository::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'name' => 'acme/other',
        ]);
        $series = SprintSeries::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
        ]);
        $siblingSprint = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'sprint_series_id' => $series->id,
        ]);
        $targetSprint = Container::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'status_set_id' => $fixture['set']->id,
            'sprint_series_id' => $series->id,
        ]);

        ContainerRepository::factory()->create([
            'container_id' => $siblingSprint->id,
            'repository_id' => $repo->id,
        ]);
        $fixture['trigger']->update(['container_id' => $targetSprint->id]);

        // Later linking another repo directly to the target sprint overrides the series link.
        ContainerRepository::factory()->create([
            'container_id' => $targetSprint->id,
            'repository_id' => $otherRepo->id,
        ]);

        $result = app(HandleGitHubIssueWebhook::class)->handle(
            $repo,
            'issues',
            githubIssueLabeledPayload(repoName: $repo->name, issueId: 40004, issueNumber: 13),
        );

        expect($result->outcome)->toBe(GitHubIssueTriggerOutcome::SkippedContainerUnavailable)
            ->and(AiRun::query()->withoutGlobalScope('stack')->where('repository_id', $otherRepo->id)->exists())->toBeFalse();
    });

    it('starts Karl on a labeled issue and triggers Rune\'s automatic review once Karl opens a PR', function (): void {
        $fixture = issueWebhookFixture();
        $repo = $fixture['repository'];

        $result = app(HandleGitHubIssueWebhook::class)->handle(
            $repo,
            'issues',
            githubIssueLabeledPayload(repoName: $repo->name, issueId: 50001, issueNumber: 99, title: 'Add dark mode toggle'),
        );

        expect($result->outcome)->toBe(GitHubIssueTriggerOutcome::Started);

        $task = Task::query()->where('public_id', $result->task_public_id)->sole();

        // Runtime claims Karl's run; Karl moves the task to In progress.
        syncAgentRuntime($fixture);
        expect($task->fresh()->status->key)->toBe('in_progress');

        $karlAttempt = AiRunAttempt::query()
            ->withoutGlobalScope('stack')
            ->where('runtime_id', $fixture['karl']->runtime_id)
            ->where('status', AgentRunStatus::Running)
            ->sole();

        [$owner, $repoSlug] = explode('/', $repo->name, 2);
        $prUrl = "https://github.com/{$repo->name}/pull/101";

        TaskPullRequest::factory()->create([
            'task_id' => $task->id,
            'repository_id' => $repo->id,
            'url' => $prUrl,
            'owner' => $owner,
            'repo' => $repoSlug,
            'number' => 101,
            'state' => PullRequestState::Open,
        ]);

        // Karl finishes and attaches the PR; task moves to Ready for review and Rune starts automatically.
        syncAgentRuntime($fixture, attempts: [[
            'attempt' => $karlAttempt->public_id,
            'state' => AgentRunStatus::Succeeded->value,
            'summary' => 'Implemented the dark mode toggle.',
            'pull_request_url' => $prUrl,
        ]]);

        $runeRun = AiRun::query()
            ->withoutGlobalScope('stack')
            ->where('agent_id', $fixture['rune']->id)
            ->where('task_id', $task->id)
            ->sole();

        expect($task->fresh()->status->key)->toBe('ready')
            ->and($runeRun->requested_by)->toBe($fixture['user']->id)
            ->and($runeRun->pull_request_url)->toBe($prUrl)
            ->and($runeRun->prompt)->toContain('Verdict: approve');
    });
});
