<?php

use App\Actions\GitHubCiTrigger\CreateGitHubCiTrigger;
use App\Actions\GitHubCiTrigger\Data\CreateGitHubCiTriggerData;
use App\Actions\GitHubCiTrigger\HandleGitHubCiFailureWebhook;
use App\Enums\AgentKind;
use App\Enums\AgentRunPurpose;
use App\Enums\AgentRunStatus;
use App\Enums\GitHubCiTriggerOutcome;
use App\Enums\PullRequestState;
use App\Enums\TaskType;
use App\Models\AiAgent;
use App\Models\AiRepository;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\Container;
use App\Models\ContainerRepository;
use App\Models\GitHubCiTrigger;
use App\Models\GitHubCiTriggerEvent;
use App\Models\SprintSeries;
use App\Models\StackGitHubSetting;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskPullRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();
});

/**
 * @return array<string, mixed>
 */
function ciWebhookFixture(
    int $maxRunsPerHour = 5,
    bool $enabled = true,
    ?string $workflowName = null,
    string $branch = 'main',
): array {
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

    StackGitHubSetting::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'token' => 'ghp_test_read_token',
    ]);

    $created = app(CreateGitHubCiTrigger::class)->handle(
        $fixture['user'],
        CreateGitHubCiTriggerData::from([
            'repository_public_id' => $fixture['repository']->public_id,
            'container_public_id' => $fixture['container']->public_id,
            'agent_public_id' => $fixture['karl']->public_id,
            'branch' => $branch,
            'workflow_name' => $workflowName,
            'max_runs_per_hour' => $maxRunsPerHour,
            'enabled' => $enabled,
        ]),
    );

    $fixture['trigger'] = GitHubCiTrigger::query()->withoutGlobalScope('stack')->where('public_id', $created->trigger->public_id)->sole();
    $fixture['repository'] = $fixture['repository']->fresh();

    return $fixture;
}

/**
 * @return array<string, mixed>
 */
function workflowRunFailedPayload(
    string $repoName = 'acme/web',
    int $runId = 5001,
    string $workflowName = 'CI',
    string $branch = 'main',
    string $headSha = 'abcdef1234567890abcdef1234567890abcdef12',
    string $action = 'completed',
    string $conclusion = 'failure',
    string $event = 'push',
    ?string $headRepoFullName = null,
): array {
    return [
        'action' => $action,
        'repository' => ['full_name' => $repoName],
        'workflow_run' => [
            'id' => $runId,
            'name' => $workflowName,
            'head_branch' => $branch,
            'head_sha' => $headSha,
            'event' => $event,
            'conclusion' => $conclusion,
            'html_url' => "https://github.com/{$repoName}/actions/runs/{$runId}",
            'head_repository' => ['full_name' => $headRepoFullName ?? $repoName],
            'head_commit' => [
                'message' => "Fix login redirect\n\nExtra details",
                'author' => ['name' => 'Morten From'],
            ],
        ],
    ];
}

function fakeFailingJobLog(string $repoName, int $runId, int $jobId = 8801, string $log = "Running tests...\n\e[31mFAILED Tests\\LoginTest\e[0m\nAssertion failed"): void
{
    Http::fake([
        "api.github.com/repos/{$repoName}/actions/runs/{$runId}/jobs*" => Http::response([
            'jobs' => [
                [
                    'id' => 8800,
                    'name' => 'Lint',
                    'conclusion' => 'success',
                    'html_url' => "https://github.com/{$repoName}/actions/runs/{$runId}/job/8800",
                    'steps' => [],
                ],
                [
                    'id' => $jobId,
                    'name' => 'Tests on Postgres',
                    'conclusion' => 'failure',
                    'html_url' => "https://github.com/{$repoName}/actions/runs/{$runId}/job/{$jobId}",
                    'steps' => [
                        ['name' => 'Checkout', 'conclusion' => 'success'],
                        ['name' => 'Run php artisan test --compact', 'conclusion' => 'failure'],
                    ],
                ],
            ],
        ]),
        "api.github.com/repos/{$repoName}/actions/jobs/{$jobId}/logs" => Http::response('', 302, [
            'Location' => 'https://pipelines.actions.githubusercontent.com/logs/job-8801.txt?sig=abc',
        ]),
        'pipelines.actions.githubusercontent.com/logs/job-8801.txt*' => Http::response($log, 200),
    ]);
}

describe('HandleGitHubCiFailureWebhook action', function (): void {
    it('ignores non-workflow_run events, non-failures, pull_request events, fork spoofing, other branches, and mismatched workflows', function (): void {
        $fixture = ciWebhookFixture(workflowName: 'CI');
        $repo = $fixture['repository'];
        $handler = app(HandleGitHubCiFailureWebhook::class);

        expect($handler->handle($repo, 'issues', [])->status)->toBe('ignored')
            ->and($handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, action: 'requested'))->status)->toBe('ignored')
            ->and($handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, conclusion: 'success'))->status)->toBe('ignored')
            ->and($handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, conclusion: 'cancelled'))->status)->toBe('ignored')
            ->and($handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, event: 'pull_request'))->status)->toBe('ignored')
            ->and($handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, event: 'pull_request_target'))->status)->toBe('ignored')
            ->and($handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, headRepoFullName: 'stranger/fork'))->status)->toBe('ignored')
            ->and($handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, branch: 'feat/other'))->status)->toBe('ignored')
            ->and($handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, workflowName: 'Rust'))->status)->toBe('ignored')
            ->and($handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: 'other/repo'))->status)->toBe('ignored');

        expect(GitHubCiTriggerEvent::query()->withoutGlobalScope('stack')->where('trigger_id', $fixture['trigger']->id)->count())->toBe(0);
    });

    it('fetches the failing job log without leaking the token on redirect, creates a bug task, and starts Karl immediately', function (): void {
        $fixture = ciWebhookFixture();
        $repo = $fixture['repository'];
        fakeFailingJobLog($repo->name, 5001);

        $result = app(HandleGitHubCiFailureWebhook::class)->handle(
            $repo,
            'workflow_run',
            workflowRunFailedPayload(repoName: $repo->name, runId: 5001),
            'delivery-ci-1',
        );

        expect($result->ok)->toBeTrue()
            ->and($result->status)->toBe('started')
            ->and($result->outcome)->toBe(GitHubCiTriggerOutcome::Started)
            ->and($result->task_public_id)->not->toBeNull()
            ->and($result->run_public_id)->not->toBeNull();

        $task = Task::query()->where('public_id', $result->task_public_id)->sole();
        expect($task->type)->toBe(TaskType::Bug)
            ->and($task->container_id)->toBe($fixture['container']->id)
            ->and($task->title)->toBe('CI failed: CI on main (abcdef1)')
            ->and($task->description)->toContain('Tests on Postgres')
            ->and($task->description)->toContain('Run php artisan test --compact')
            ->and($task->description)->toContain('FAILED Tests\\LoginTest')
            ->and($task->description)->not->toContain("\e[31m")
            ->and($task->assignees()->pluck('users.id')->all())->toBe([$fixture['karl']->user_id]);

        $run = AiRun::query()->withoutGlobalScope('stack')->where('public_id', $result->run_public_id)->sole();
        expect($run->agent_id)->toBe($fixture['karl']->id)
            ->and($run->task_id)->toBe($task->id)
            ->and($run->repository_id)->toBe($repo->id)
            ->and($run->requested_by)->toBe($fixture['user']->id)
            ->and($run->routine_id)->toBeNull()
            ->and($run->purpose)->toBe(AgentRunPurpose::Work)
            ->and($run->status)->toBe(AgentRunStatus::Queued);

        // Verify the GitHub token was sent to api.github.com, never forwarded to the redirected log host,
        // and that the redirected log requested the final bytes via a suffix Range header.
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'api.github.com') && $request->hasHeader('Authorization', 'Bearer ghp_test_read_token'));
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'pipelines.actions.githubusercontent.com')
            && ! $request->hasHeader('Authorization')
            && $request->hasHeader('Range', 'bytes=-131072'));
    });

    it('still creates the bug task and starts the run when fetching the log fails or redirects to an untrusted host', function (): void {
        $fixture = ciWebhookFixture();
        $repo = $fixture['repository'];

        Http::fake([
            "api.github.com/repos/{$repo->name}/actions/runs/5002/jobs*" => Http::response([
                'jobs' => [[
                    'id' => 8802,
                    'name' => 'Checks',
                    'conclusion' => 'failure',
                    'html_url' => "https://github.com/{$repo->name}/actions/runs/5002/job/8802",
                    'steps' => [['name' => 'PHPStan', 'conclusion' => 'failure']],
                ]],
            ]),
            "api.github.com/repos/{$repo->name}/actions/jobs/8802/logs" => Http::response('', 302, [
                'Location' => 'https://evil.example.test/steal',
            ]),
        ]);

        $result = app(HandleGitHubCiFailureWebhook::class)->handle(
            $repo,
            'workflow_run',
            workflowRunFailedPayload(repoName: $repo->name, runId: 5002, headSha: '1111111234567890abcdef1234567890abcdef12'),
        );

        expect($result->outcome)->toBe(GitHubCiTriggerOutcome::Started);

        $task = Task::query()->where('public_id', $result->task_public_id)->sole();
        expect($task->description)->toContain('Checks')
            ->and($task->description)->toContain('PHPStan')
            ->and($task->description)->toContain('could not be fetched');

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'evil.example.test'));
    });

    it('deduplicates repeated CI failures for the same commit SHA', function (): void {
        $fixture = ciWebhookFixture();
        $repo = $fixture['repository'];
        fakeFailingJobLog($repo->name, 6001);

        $handler = app(HandleGitHubCiFailureWebhook::class);
        $sha = '2222222234567890abcdef1234567890abcdef12';

        $first = $handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, runId: 6001, headSha: $sha));
        $second = $handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, runId: 6002, headSha: $sha));

        expect($first->outcome)->toBe(GitHubCiTriggerOutcome::Started)
            ->and($second->status)->toBe('skipped')
            ->and($second->outcome)->toBe(GitHubCiTriggerOutcome::SkippedDuplicate);

        $events = GitHubCiTriggerEvent::query()->withoutGlobalScope('stack')->where('trigger_id', $fixture['trigger']->id)->orderBy('id')->get();
        expect($events)->toHaveCount(2)
            ->and($events[0]->dedupe_key)->toBe("{$fixture['trigger']->id}:{$sha}")
            ->and($events[1]->dedupe_key)->toBeNull();
    });

    it('enforces the hourly rate limit and allows skipped commits once the window passes', function (): void {
        $fixture = ciWebhookFixture(maxRunsPerHour: 2);
        $repo = $fixture['repository'];
        Http::fake(['*' => Http::response(['jobs' => []])]);

        $handler = app(HandleGitHubCiFailureWebhook::class);

        $first = $handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, runId: 7001, headSha: 'aaaaaaa111111111111111111111111111111111'));
        $second = $handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, runId: 7002, headSha: 'bbbbbbb111111111111111111111111111111111'));
        $thirdBlocked = $handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, runId: 7003, headSha: 'ccccccc111111111111111111111111111111111'));

        expect($first->outcome)->toBe(GitHubCiTriggerOutcome::Started)
            ->and($second->outcome)->toBe(GitHubCiTriggerOutcome::Started)
            ->and($thirdBlocked->outcome)->toBe(GitHubCiTriggerOutcome::SkippedRateLimited);

        $this->travel(61)->minutes();

        $thirdAllowed = $handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, runId: 7004, headSha: 'ccccccc111111111111111111111111111111111'));
        expect($thirdAllowed->outcome)->toBe(GitHubCiTriggerOutcome::Started);
    });

    it('skips when paused, when agent is unavailable, or when the container resolves to a different repo', function (): void {
        $fixture = ciWebhookFixture(enabled: false);
        $repo = $fixture['repository'];
        $handler = app(HandleGitHubCiFailureWebhook::class);

        $paused = $handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, runId: 8001, headSha: 'ddddddd111111111111111111111111111111111'));
        expect($paused->outcome)->toBe(GitHubCiTriggerOutcome::SkippedDisabled);

        $fixture['trigger']->update(['enabled' => true]);
        $fixture['karl']->update(['active' => false]);

        $noAgent = $handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, runId: 8002, headSha: 'eeeeeee111111111111111111111111111111111'));
        expect($noAgent->outcome)->toBe(GitHubCiTriggerOutcome::SkippedAgentUnavailable);

        $fixture['karl']->update(['active' => true]);
        $otherRepo = AiRepository::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'acme/other']);
        $series = SprintSeries::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id]);
        $siblingSprint = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id, 'sprint_series_id' => $series->id]);
        $targetSprint = Container::factory()->create(['stack_id' => $fixture['stack']->id, 'status_set_id' => $fixture['set']->id, 'sprint_series_id' => $series->id]);
        ContainerRepository::factory()->create(['container_id' => $siblingSprint->id, 'repository_id' => $repo->id]);
        ContainerRepository::factory()->create(['container_id' => $targetSprint->id, 'repository_id' => $otherRepo->id]);
        $fixture['trigger']->update(['container_id' => $targetSprint->id]);

        $wrongRepo = $handler->handle($repo, 'workflow_run', workflowRunFailedPayload(repoName: $repo->name, runId: 8003, headSha: 'fffffff111111111111111111111111111111111'));
        expect($wrongRepo->outcome)->toBe(GitHubCiTriggerOutcome::SkippedContainerUnavailable);
    });

    it('starts Karl on a main CI failure and triggers Rune\'s automatic review once Karl opens a fix PR', function (): void {
        $fixture = ciWebhookFixture();
        $repo = $fixture['repository'];
        fakeFailingJobLog($repo->name, 9001);

        $result = app(HandleGitHubCiFailureWebhook::class)->handle(
            $repo,
            'workflow_run',
            workflowRunFailedPayload(repoName: $repo->name, runId: 9001, headSha: '9999999111111111111111111111111111111111'),
        );

        expect($result->outcome)->toBe(GitHubCiTriggerOutcome::Started);

        $task = Task::query()->where('public_id', $result->task_public_id)->sole();
        expect($task->type)->toBe(TaskType::Bug);

        syncAgentRuntime($fixture);
        expect($task->fresh()->status->key)->toBe('in_progress');

        $karlAttempt = AiRunAttempt::query()
            ->withoutGlobalScope('stack')
            ->where('runtime_id', $fixture['karl']->runtime_id)
            ->where('status', AgentRunStatus::Running)
            ->sole();

        [$owner, $repoSlug] = explode('/', $repo->name, 2);
        $prUrl = "https://github.com/{$repo->name}/pull/202";

        TaskPullRequest::factory()->create([
            'task_id' => $task->id,
            'repository_id' => $repo->id,
            'url' => $prUrl,
            'owner' => $owner,
            'repo' => $repoSlug,
            'number' => 202,
            'state' => PullRequestState::Open,
        ]);

        syncAgentRuntime($fixture, attempts: [[
            'attempt' => $karlAttempt->public_id,
            'state' => AgentRunStatus::Succeeded->value,
            'summary' => 'Fixed the failing test on main.',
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

    it('uses the failing trigger branch as the queued run base branch for non-default branches', function (): void {
        $fixture = ciWebhookFixture(branch: 'release/1.0');
        $repo = $fixture['repository'];
        Http::fake(['*' => Http::response(['jobs' => []])]);

        $result = app(HandleGitHubCiFailureWebhook::class)->handle(
            $repo,
            'workflow_run',
            workflowRunFailedPayload(repoName: $repo->name, runId: 9101, branch: 'release/1.0', headSha: '1234567890abcdef1234567890abcdef12345678'),
        );

        expect($result->outcome)->toBe(GitHubCiTriggerOutcome::Started);

        $run = AiRun::query()->withoutGlobalScope('stack')->where('public_id', $result->run_public_id)->sole();
        expect($run->context_snapshot['repository']['default_branch'] ?? null)->toBe('release/1.0');
    });

    it('reclaims abandoned unfinished claims so interrupted deliveries do not block retries', function (): void {
        $fixture = ciWebhookFixture(maxRunsPerHour: 1);
        $repo = $fixture['repository'];
        $sha = 'deadbeef1234567890abcdef1234567890abcdef';
        Http::fake(['*' => Http::response(['jobs' => []])]);

        $abandoned = GitHubCiTriggerEvent::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'trigger_id' => $fixture['trigger']->id,
            'repository_id' => $repo->id,
            'head_sha' => $sha,
            'outcome' => GitHubCiTriggerOutcome::Started,
            'dedupe_key' => GitHubCiTriggerEvent::dedupeKey($fixture['trigger']->id, $sha),
            'task_id' => null,
            'run_id' => null,
            'created_at' => now()->subMinutes(5),
        ]);

        $result = app(HandleGitHubCiFailureWebhook::class)->handle(
            $repo,
            'workflow_run',
            workflowRunFailedPayload(repoName: $repo->name, runId: 9201, headSha: $sha),
        );

        expect($result->outcome)->toBe(GitHubCiTriggerOutcome::Started)
            ->and(GitHubCiTriggerEvent::query()->withoutGlobalScope('stack')->whereKey($abandoned->id)->exists())->toBeFalse();
    });

    it('paginates through workflow jobs and streams only the tail of large failing job logs', function (): void {
        $fixture = ciWebhookFixture();
        $repo = $fixture['repository'];
        $passingPage = array_map(
            fn (int $index): array => [
                'id' => 1000 + $index,
                'name' => "Matrix job {$index}",
                'conclusion' => 'success',
                'html_url' => "https://github.com/{$repo->name}/actions/runs/9301/job/".(1000 + $index),
                'steps' => [],
            ],
            range(1, 100),
        );
        $largeLog = str_repeat("ok line\n", 30000)."FINAL_FAILURE_MARKER: assertion failed\n";

        Http::fake(function (Request $request) use ($repo, $passingPage, $largeLog) {
            if (str_contains($request->url(), "/repos/{$repo->name}/actions/runs/9301/jobs")) {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

                if (($query['page'] ?? '1') === '1') {
                    return Http::response(['jobs' => $passingPage]);
                }

                return Http::response([
                    'jobs' => [[
                        'id' => 9399,
                        'name' => 'Matrix job 101 (failing)',
                        'conclusion' => 'failure',
                        'html_url' => "https://github.com/{$repo->name}/actions/runs/9301/job/9399",
                        'steps' => [['name' => 'Run suite', 'conclusion' => 'failure']],
                    ]],
                ]);
            }

            if (str_contains($request->url(), "/repos/{$repo->name}/actions/jobs/9399/logs")) {
                return Http::response($largeLog, 200);
            }

            return Http::response([], 404);
        });

        $result = app(HandleGitHubCiFailureWebhook::class)->handle(
            $repo,
            'workflow_run',
            workflowRunFailedPayload(repoName: $repo->name, runId: 9301, headSha: 'facefeed1234567890abcdef1234567890abcdef'),
        );

        expect($result->outcome)->toBe(GitHubCiTriggerOutcome::Started);

        $task = Task::query()->where('public_id', $result->task_public_id)->sole();
        expect($task->description)->toContain('Matrix job 101 (failing)')
            ->and($task->description)->toContain('FINAL_FAILURE_MARKER: assertion failed');
    });

    it('stops without creating duplicate work if its claim was reclaimed during log download', function (): void {
        $fixture = ciWebhookFixture();
        $repo = $fixture['repository'];
        $sha = 'cafebabe1234567890abcdef1234567890abcdef';

        Http::fake(function (Request $request) use ($fixture) {
            // Simulate another delivery reclaiming this claim while the log request was slow.
            GitHubCiTriggerEvent::query()
                ->withoutGlobalScope('stack')
                ->where('trigger_id', $fixture['trigger']->id)
                ->whereNull('task_id')
                ->delete();

            return Http::response(['jobs' => []]);
        });

        $result = app(HandleGitHubCiFailureWebhook::class)->handle(
            $repo,
            'workflow_run',
            workflowRunFailedPayload(repoName: $repo->name, runId: 9401, headSha: $sha),
        );

        expect($result->status)->toBe('ignored')
            ->and($result->task_public_id)->toBeNull()
            ->and(AiRun::query()->withoutGlobalScope('stack')->where('repository_id', $repo->id)->exists())->toBeFalse();
    });

    it('falls back to creating the bug task if reading the log stream throws mid-body', function (): void {
        $fixture = ciWebhookFixture();
        $repo = $fixture['repository'];

        Http::fake(function (Request $request) use ($repo) {
            if (str_contains($request->url(), "/repos/{$repo->name}/actions/runs/9501/jobs")) {
                return Http::response([
                    'jobs' => [[
                        'id' => 9599,
                        'name' => 'Tests on Postgres',
                        'conclusion' => 'failure',
                        'html_url' => "https://github.com/{$repo->name}/actions/runs/9501/job/9599",
                        'steps' => [['name' => 'Run tests', 'conclusion' => 'failure']],
                    ]],
                ]);
            }

            throw new RuntimeException('Simulated mid-stream read timeout');
        });

        $result = app(HandleGitHubCiFailureWebhook::class)->handle(
            $repo,
            'workflow_run',
            workflowRunFailedPayload(repoName: $repo->name, runId: 9501, headSha: 'baddcafe1234567890abcdef1234567890abcdef'),
        );

        expect($result->outcome)->toBe(GitHubCiTriggerOutcome::Started);

        $task = Task::query()->where('public_id', $result->task_public_id)->sole();
        expect($task->description)->toContain('Tests on Postgres')
            ->and($task->description)->toContain('could not be fetched');
    });
});
