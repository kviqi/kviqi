<?php

use App\Actions\AgentConnection\Helpers\McpConnectionClient;
use App\Actions\AgentGateway\Helpers\RunGatewayContext;
use App\Actions\AgentLane\Data\SaveAgentLaneRuleData;
use App\Actions\AgentLane\SaveAgentLaneRule;
use App\Actions\AgentRun\CreateAgentRun;
use App\Actions\AgentRun\Data\CreateAgentRunData;
use App\Actions\AgentRuntime\Data\RuntimeSyncData;
use App\Actions\AgentRuntime\Data\RuntimeSyncResultData;
use App\Actions\AgentRuntime\SyncRuntime;
use App\Actions\ProjectFile\UploadProjectFile;
use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\SyncTaskAssignees;
use App\Enums\ContainerVisibility;
use App\Models\AiRunAttempt;
use App\Models\AiRunToken;
use App\Models\ProjectFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

use App\Actions\AgentConnection\AddConnection;
use App\Actions\AgentConnection\Data\SaveConnectionData;
use App\Actions\ApiRuntime\AddApiRuntime;
use App\Actions\ApiRuntime\Data\AddApiRuntimeData;
use App\Actions\ApiRuntime\RunApiAgent;
use App\Actions\Task\Data\CreateSubtaskData;
use App\Actions\Task\Data\CreateTaskData;
use App\Actions\Task\Data\UpdateTaskData;
use App\Enums\AgentKind;
use App\Enums\AgentRunStatus;
use App\Enums\AiProvider;
use App\Enums\ContainerType;
use App\Enums\PullRequestState;
use App\Models\AiAgent;
use App\Models\AiConnection;
use App\Models\AiRepository;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\AiRuntime;
use App\Models\Container;
use App\Models\ContainerRepository;
use App\Models\Conversation;
use App\Models\Stack;
use App\Models\Status;
use App\Models\StatusSet;
use App\Models\Task;
use App\Models\TaskContainerPlacement;
use App\Models\TaskPullRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Client\Primitives\Tool as McpClientTool;
use Laravel\Mcp\Client\Schema\ToolResult;

/**
 * @return array{stack: Stack, admin: User, member: User, set: StatusSet, container: Container}
 */
function stackFixture(): array
{
    $stack = Stack::factory()->create();
    $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
    $member = User::factory()->create(['stack_id' => $stack->id]);
    $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
    $container = Container::factory()->create([
        'stack_id' => $stack->id,
        'status_set_id' => $set->id,
    ]);

    return compact('stack', 'admin', 'member', 'set', 'container');
}

/**
 * @return array{stack: Stack, set: StatusSet, open: Status, done: Status, container: Container, user: User}
 */
function taskFixture(): array
{
    $stack = Stack::factory()->create();
    $user = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
    $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
    $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
    $done = Status::factory()->for($set)->done()->create(['sort_order' => 1]);
    $container = Container::factory()->create([
        'stack_id' => $stack->id,
        'status_set_id' => $set->id,
    ]);

    return compact('stack', 'set', 'open', 'done', 'container', 'user');
}

/**
 * @return array{set: StatusSet, container: Container, open: Status, done: Status}
 */
function secondaryTaskContainerFixture(?Stack $stack = null): array
{
    $stack ??= Stack::factory()->create();
    $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
    $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
    $done = Status::factory()->for($set)->done()->create(['sort_order' => 1]);
    $container = Container::factory()->create([
        'stack_id' => $stack->id,
        'status_set_id' => $set->id,
    ]);

    return [
        'set' => $set,
        'container' => $container,
        'open' => $open,
        'done' => $done,
    ];
}

/**
 * @param  callable(): mixed  $callback
 */
function expectValidationError(callable $callback, string $key): void
{
    try {
        $callback();
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($key);

        return;
    }

    throw new RuntimeException('Expected a validation exception.');
}

function expectSecondarySortOrder(Task $task, Container $container, int $sortOrder): void
{
    $placement = TaskContainerPlacement::where('task_id', $task->id)
        ->where('container_id', $container->id)
        ->first();

    expect($placement->sort_order)->toBe($sortOrder);
}

function taskActorForStack(Stack $stack): User
{
    return User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
}

/**
 * @return array{stack: Stack, member: User, set: StatusSet, open: Status, done: Status}
 */
function sprintSeriesFixture(): array
{
    $stack = Stack::factory()->create();
    $member = User::factory()->create(['stack_id' => $stack->id]);
    $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
    $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
    $done = Status::factory()->for($set)->done()->create(['sort_order' => 1]);

    return compact('stack', 'member', 'set', 'open', 'done');
}

function createTaskData(Container $container, array $overrides = []): CreateTaskData
{
    return CreateTaskData::from(array_merge([
        'container_public_id' => $container->public_id,
        'type' => 'task',
        'title' => 'Task '.uniqid(),
        'description' => null,
        'due_date' => null,
        'status_key' => null,
        'time_estimate_minutes' => null,
        'sprint_points' => null,
        'priority' => null,
        'roi' => null,
        'team_key' => null,
        'assignee_emails' => null,
        'stakeholder_emails' => null,
    ], $overrides));
}

function createSubtaskData(array $overrides = []): CreateSubtaskData
{
    return CreateSubtaskData::from(array_merge([
        'type' => 'task',
        'title' => 'Subtask '.uniqid(),
        'description' => null,
        'due_date' => null,
        'status_key' => null,
        'time_estimate_minutes' => null,
        'sprint_points' => null,
        'priority' => null,
        'roi' => null,
        'team_key' => null,
        'assignee_emails' => null,
        'stakeholder_emails' => null,
    ], $overrides));
}

function updateTaskData(Task $task, array $overrides = []): UpdateTaskData
{
    $task->loadMissing('container');

    return UpdateTaskData::from(array_merge([
        'container_public_id' => $task->container->public_id,
        'type' => $task->type->value,
        'title' => $task->title,
        'description' => null,
        'due_date' => null,
        'status_key' => null,
        'time_estimate_minutes' => null,
        'sprint_points' => null,
        'priority' => null,
        'roi' => null,
        'team_key' => null,
        'assignee_emails' => null,
        'stakeholder_emails' => null,
    ], $overrides));
}

function runtimeSyncData(array $overrides = []): RuntimeSyncData
{
    return RuntimeSyncData::from(array_merge([
        'protocol' => SyncRuntime::PROTOCOL_VERSION,
        'daemon_version' => '0.1.0',
        'capacity' => 1,
    ], $overrides));
}

/**
 * A task, and a general agent called Frank owned by the fixture's user, or by
 * the person `$makeOwner` creates from the fixture.
 *
 * @param  (Closure(array<string, mixed>): User)|null  $makeOwner
 * @return array<string, mixed>
 */
function agentTaskFixture(?Closure $makeOwner = null): array
{
    $fixture = taskFixture();
    $fixture['task'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Pick a database']);
    $fixture['owner'] = $makeOwner === null ? $fixture['user'] : $makeOwner($fixture);
    $fixture['agent'] = AiAgent::factory()->ownedBy($fixture['owner'])->create(['kind' => AgentKind::General, 'name' => 'Frank']);

    return $fixture;
}

/**
 * Frank from `agentTaskFixture()` as a coding agent, or another kind, on a task whose container
 * is linked to the stack's acme/web repository unless `$withRepository` is false.
 *
 * @return array<string, mixed>
 */
function codingAgentFixture(bool $withRepository = true, AgentKind $kind = AgentKind::Coding): array
{
    $fixture = agentTaskFixture();
    $fixture['agent']->update(['kind' => $kind]);

    if ($withRepository) {
        $fixture['repository'] = AiRepository::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'name' => 'acme/web',
            'default_branch' => 'develop',
            'setup_commands' => ['composer install'],
            'test_commands' => ['php artisan test'],
        ]);
        ContainerRepository::factory()->create(['container_id' => $fixture['container']->id, 'repository_id' => $fixture['repository']->id]);
    }

    return $fixture;
}

/**
 * The fixture's person starts the fixture's agent on its task.
 *
 * @param  array<string, mixed>  $fixture
 */
function startCodingRun(array $fixture): AiRun
{
    $result = app(CreateAgentRun::class)->handle($fixture['user'], $fixture['task'], CreateAgentRunData::from([
        'agent_public_id' => $fixture['agent']->public_id,
        'prompt' => 'Fix the login page',
    ]));

    return AiRun::query()->where('public_id', $result->public_id)->sole();
}

/**
 * Assign the fixture's task to its agent, or another, which queues a run on it.
 *
 * @param  array<string, mixed>  $fixture
 */
function assignTaskToFixtureAgent(array $fixture, ?AiAgent $agent = null): void
{
    app(SyncTaskAssignees::class)->handle($fixture['task'], SyncTaskAssigneesData::from([
        'container_public_id' => $fixture['container']->public_id,
        'assignee_emails' => [($agent ?? $fixture['agent'])->user->email],
    ]), $fixture['user']);
}

/**
 * Set an agent's lanes in the fixture container, the way its Agents settings page does.
 *
 * @param  array<string, mixed>  $fixture
 * @param  array<string, mixed>  $lanes
 */
function saveAgentLanes(array $fixture, AiAgent $agent, array $lanes): void
{
    app(SaveAgentLaneRule::class)->handle($fixture['container']->fresh(), $agent, SaveAgentLaneRuleData::validateAndCreate($lanes));
}

/**
 * A run queued for a machine its owner paired.
 *
 * @return array{stack: Stack, owner: User, runtime: AiRuntime, run: AiRun}
 */
function runtimeSyncFixture(): array
{
    $stack = Stack::factory()->create();
    $owner = User::factory()->create(['stack_id' => $stack->id]);
    $runtime = AiRuntime::factory()->create(['stack_id' => $stack->id, 'owner_user_id' => $owner->id]);
    $run = AiRun::factory()->create(['stack_id' => $stack->id, 'requested_by' => $owner->id, 'runtime_id' => $runtime->id]);

    return compact('stack', 'owner', 'runtime', 'run');
}

/**
 * The fixture's person, their agent Frank and a task, from `agentTaskFixture()`, with the
 * conversation between the person and Frank as `conversation` and Frank's user as `agentUser`.
 *
 * @return array<string, mixed>
 */
function agentConversationFixture(): array
{
    $fixture = agentTaskFixture();
    $fixture['agentUser'] = $fixture['agent']->user;
    $fixture['conversation'] = Conversation::factory()->between($fixture['user'], $fixture['agentUser'])->create();

    return $fixture;
}

/**
 * A member, Mia, with her own agent Frank, invited to the fixture's container, which is the
 * project "Website" holding the task "Pick a database". The stack also has a container she is
 * not invited to, with a task in it (`hiddenTask`).
 *
 * @return array<string, mixed>
 */
function containerChatFixture(ContainerType $type = ContainerType::Project): array
{
    $fixture = agentTaskFixture(function (array $fixture): User {
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Mia']);
        $fixture['container']->users()->attach($member);

        return $member;
    });
    $fixture['member'] = $fixture['owner'];
    $fixture['container']->update(['type' => $type, 'name' => 'Website']);

    $hidden = secondaryTaskContainerFixture($fixture['stack']);
    $hidden['container']->update(['visibility' => ContainerVisibility::Invited]);
    $fixture['hiddenTask'] = Task::factory()->for($hidden['container'])->for($hidden['open'], 'status')->create();

    return $fixture;
}

/**
 * Another task in the container of `containerChatFixture()`.
 *
 * @param  array<string, mixed>  $fixture
 * @param  array<string, mixed>  $attributes
 */
function containerChatTask(array $fixture, array $attributes = []): Task
{
    return Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create($attributes);
}

/**
 * The fixture agent's runs.
 *
 * @param  array<string, mixed>  $fixture
 * @return Builder<AiRun>
 */
function agentRuns(array $fixture): Builder
{
    return AiRun::query()->withoutGlobalScope('stack')->where('agent_id', $fixture['agent']->id);
}

/**
 * One sync of the fixture agent's runtime.
 *
 * @param  array<string, mixed>  $fixture
 * @param  list<array<string, mixed>>  $attempts
 */
function syncAgentRuntime(array $fixture, int $capacity = 1, array $attempts = []): RuntimeSyncResultData
{
    return app(SyncRuntime::class)->handle(
        AiRuntime::query()->findOrFail($fixture['agent']->runtime_id),
        runtimeSyncData(['capacity' => $capacity, 'attempts' => $attempts]),
    );
}

/**
 * @param  array<string, mixed>  $fixture
 */
function finishRun(array $fixture, AgentRunStatus $state, ?string $summary = null, ?string $errorCode = null): void
{
    syncAgentRuntime($fixture, attempts: [[
        'attempt' => syncAgentRuntime($fixture)->claims[0]->attempt,
        'state' => $state->value,
        'summary' => $summary,
        'error_code' => $errorCode,
    ]]);
}

/**
 * A stack member who can see one container, and a task whose main container is hidden from
 * them: it is placed in the container they can see and in a second hidden container.
 *
 * @return array{stack: Stack, admin: User, member: User, open: Status, visible: Container, hidden: Container, otherHidden: Container, task: Task}
 */
function hiddenMainContainerFixture(): array
{
    $stack = Stack::factory()->create();
    $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
    $member = User::factory()->create(['stack_id' => $stack->id]);
    $set = StatusSet::factory()->create(['stack_id' => $stack->id]);
    $open = Status::factory()->for($set)->open()->create(['sort_order' => 0]);
    Status::factory()->for($set)->done()->create(['sort_order' => 1]);
    $makeContainer = fn (string $name): Container => Container::factory()->create([
        'stack_id' => $stack->id,
        'status_set_id' => $set->id,
        'name' => $name.' '.uniqid(),
    ]);
    $hidden = $makeContainer('Secret main');
    $visible = $makeContainer('Shared board');
    $otherHidden = $makeContainer('Secret placement');
    $visible->users()->attach($member);

    $task = Task::factory()->for($hidden)->for($open, 'status')->create();
    TaskContainerPlacement::factory()->for($task)->for($visible)->for($open, 'status')->create();
    TaskContainerPlacement::factory()->for($task)->for($otherHidden)->for($open, 'status')->create();

    return compact('stack', 'admin', 'member', 'open', 'visible', 'hidden', 'otherHidden', 'task');
}

/**
 * A platform admin, who sees every container, for actions that need a viewer.
 */
function boardViewer(): User
{
    return User::factory()->admin()->create();
}

/**
 * Karl, a coding agent, and Rune, a code review agent on the same machine, on a board with the
 * lanes In progress, Ready for review and Testing between its open and done ones. Karl moves a
 * task he starts into In progress, listens there for tasks he is assigned to, and moves it into
 * Ready for review when done. Rune listens on Ready for review, moves an approved task into
 * Testing and sends one back to In progress for changes.
 *
 * @return array<string, mixed>
 */
function laneFixture(bool $withPullRequest = true): array
{
    $fixture = codingAgentFixture();
    $fixture['done']->update(['sort_order' => 4]);
    $fixture['in_progress'] = Status::factory()->for($fixture['set'])->active()->create(['key' => 'in_progress', 'name' => 'In progress', 'sort_order' => 1]);
    $fixture['ready'] = Status::factory()->for($fixture['set'])->active()->create(['key' => 'ready', 'name' => 'Ready for review', 'sort_order' => 2]);
    $fixture['testing'] = Status::factory()->for($fixture['set'])->active()->create(['key' => 'testing', 'name' => 'Testing', 'sort_order' => 3]);
    $fixture['karl'] = $fixture['agent'];
    $fixture['rune'] = AiAgent::factory()->ownedBy($fixture['user'], $fixture['karl']->runtime)->create(['kind' => AgentKind::CodeReview, 'name' => 'Rune']);

    saveAgentLanes($fixture, $fixture['karl'], ['listen_status_key' => 'in_progress', 'only_when_assigned' => true, 'start_status_key' => 'in_progress', 'done_status_key' => 'ready']);
    saveAgentLanes($fixture, $fixture['rune'], ['listen_status_key' => 'ready', 'done_status_key' => 'testing', 'changes_status_key' => 'in_progress']);

    if ($withPullRequest) {
        TaskPullRequest::factory()->create([
            'task_id' => $fixture['task']->id,
            'repository_id' => $fixture['repository']->id,
            'url' => 'https://github.com/acme/web/pull/7',
            'owner' => 'acme',
            'repo' => 'web',
            'number' => 7,
            'state' => PullRequestState::Open,
        ]);
    }

    return $fixture;
}

/**
 * Finish the run the machine is working on, claiming the next queued one first if it has none.
 * A finish can also claim the next run, so the machine may already be working on it.
 *
 * @param  array<string, mixed>  $fixture
 */
function finishWorkingRun(array $fixture, string $summary): void
{
    syncAgentRuntime($fixture);
    $attempt = AiRunAttempt::query()->withoutGlobalScope('stack')->where('runtime_id', $fixture['karl']->runtime_id)->where('status', AgentRunStatus::Running)->sole();

    syncAgentRuntime($fixture, attempts: [[
        'attempt' => $attempt->public_id,
        'state' => AgentRunStatus::Succeeded->value,
        'summary' => $summary,
    ]]);
}

/**
 * @param  array<string, mixed>  $fixture
 */
function laneStatus(array $fixture): string
{
    return $fixture['task']->fresh()->status->key;
}

/**
 * A check run as GitHub returns it. An Actions job or workflow run has the same fields.
 *
 * @return array<string, string|null>
 */
function gitHubCheckRun(string $status, ?string $conclusion = null, string $name = 'Tests', ?string $url = null): array
{
    return ['name' => $name, 'status' => $status, 'conclusion' => $conclusion, 'html_url' => $url];
}

/**
 * Fake GitHub's answers about one pull request: the pull request itself, its reviews, and the
 * check runs and combined commit status of its head commit. Pass null for a call that should
 * fail with a server error.
 *
 * @param  array<string, mixed>|null  $pull  merged over an open, non-draft pull request
 * @param  list<array<string, mixed>>|null  $reviews
 * @param  list<array<string, mixed>>|null  $checkRuns
 * @param  array<string, mixed>|null  $combinedStatus  defaults to a commit without statuses
 * @param  list<array<string, mixed>>|null  $workflowRuns  the head commit's GitHub Actions runs, read only when the check runs can't be
 * @param  array<int, list<array<string, mixed>>>  $jobs  each workflow run's jobs, by run id
 */
function fakeGitHubPullRequest(string $owner, string $repo, int $number, ?array $pull = [], ?array $reviews = [], ?array $checkRuns = [], ?array $combinedStatus = ['state' => 'pending', 'total_count' => 0, 'statuses' => []], ?array $workflowRuns = null, array $jobs = []): void
{
    $base = "api.github.com/repos/{$owner}/{$repo}";

    Http::fake([
        "{$base}/actions/runs?*" => $workflowRuns === null ? Http::response([], 403) : Http::response(['workflow_runs' => $workflowRuns]),
        "{$base}/actions/runs/*/jobs*" => fn (Request $request) => Http::response(['jobs' => $jobs[(int) basename(dirname((string) parse_url($request->url(), PHP_URL_PATH)))] ?? []]),
        "{$base}/pulls/{$number}/reviews*" => $reviews === null ? Http::response([], 500) : Http::response($reviews),
        "{$base}/commits/*/check-runs*" => $checkRuns === null
            ? Http::response([], 500)
            : Http::response(['total_count' => count($checkRuns), 'check_runs' => $checkRuns]),
        "{$base}/commits/*/status" => $combinedStatus === null ? Http::response([], 500) : Http::response($combinedStatus),
        "{$base}/pulls/{$number}" => $pull === null ? Http::response(['message' => 'Server Error'], 500) : Http::response(array_replace([
            'number' => $number,
            'title' => 'Add login',
            'state' => 'open',
            'draft' => false,
            'merged' => false,
            'merged_at' => null,
            'head' => ['ref' => 'feature/login', 'sha' => 'abc123'],
            'user' => ['login' => 'octocat'],
            'requested_reviewers' => [],
            'requested_teams' => [],
        ], $pull)),
    ]);
}

/**
 * Frank from `agentTaskFixture()`, a general agent its user owns, with a routine of his that is
 * due now: daily, answering in the user's inbox, with every action off unless `$attributes` say.
 *
 * @param  array<string, mixed>  $attributes
 * @return array<string, mixed>
 */
function routineFixture(array $attributes = []): array
{
    $fixture = agentTaskFixture();
    $fixture['routine'] = AiRoutine::factory()->forAgent($fixture['agent'])->due()->create($attributes);

    return $fixture;
}

/**
 * The runs a routine started.
 *
 * @return Builder<AiRun>
 */
function routineRuns(AiRoutine $routine): Builder
{
    return AiRun::query()->withoutGlobalScope('stack')->where('routine_id', $routine->id);
}

/**
 * Upload a text file as the fixture's person, or another, to the project or a task.
 *
 * @param  array<string, mixed>  $fixture
 */
function uploadTextFile(array $fixture, string $name, string $text, Container|Task|null $target = null, ?User $uploader = null, ?string $commentPublicId = null): ProjectFile
{
    return app(UploadProjectFile::class)->handle($uploader ?? $fixture['user'], $target ?? $fixture['container'], UploadedFile::fake()->createWithContent($name, $text), commentPublicId: $commentPublicId);
}

/**
 * A Markdown contract long enough for several parts.
 */
function contractText(): string
{
    return "# Supplier contract\n\nThe agreement between Acme and us on prices.\n\n## Prices\n\n".str_repeat('Every widget costs ten kroner. ', 60)
        ."\n\n## Termination\n\nIt may be ended with three months' notice.";
}

/**
 * A member asked their agent to work on a task in a container they are invited to.
 * The run is live, and this request acts for its token, as the gateway middleware does.
 *
 * @param  array<string, mixed>  $runAttributes
 * @return array<string, mixed>
 */
function agentGatewayFixture(array $runAttributes = []): array
{
    $fixture = agentTaskFixture(function (array $fixture): User {
        $requester = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $fixture['container']->users()->attach($requester);

        return $requester;
    });
    $fixture['requester'] = $fixture['owner'];
    $fixture['run'] = AiRun::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'agent_id' => $fixture['agent']->id,
        'requested_by' => $fixture['requester']->id,
        'task_id' => $fixture['task']->id,
        'runtime_id' => $fixture['agent']->runtime_id,
        'status' => AgentRunStatus::Running,
        ...$runAttributes,
    ]);
    $fixture['token'] = AiRunToken::factory()->forAttempt(AiRunAttempt::factory()->forRun($fixture['run'])->create())->create();

    actForGatewayRun($fixture);

    return $fixture;
}

/**
 * Point the fixture's run at the requester's direct conversation with the agent, as when someone
 * messages the agent from their inbox, and act for it again.
 *
 * @param  array<string, mixed>  $fixture
 */
function gatewayRunInDirectConversation(array $fixture): Conversation
{
    $direct = Conversation::factory()->between($fixture['requester'], $fixture['agent']->user)->create();
    $fixture['run']->update(['conversation_id' => $direct->id]);
    actForGatewayRun($fixture);

    return $direct;
}

/**
 * Act for the fixture's run token as it is stored now, signed in as its agent,
 * as the middleware does on each request.
 *
 * @param  array<string, mixed>  $fixture
 */
function actForGatewayRun(array $fixture): void
{
    $token = $fixture['token']->fresh(['attempt.run.agent.user', 'attempt.run.requester']);

    app(RunGatewayContext::class)->actFor($token);
    test()->actingAs($token->attempt->run->agent->user);
}

/**
 * Another container in the fixture's stack, optionally with the requester invited to it.
 *
 * @param  array<string, mixed>  $fixture
 * @return array<string, mixed>
 */
function gatewayContainer(array $fixture, ContainerVisibility $visibility, bool $requesterInvited = false): array
{
    $container = secondaryTaskContainerFixture($fixture['stack']);
    $container['container']->update(['visibility' => $visibility]);

    if ($requesterInvited) {
        $container['container']->users()->attach($fixture['requester']);
    }

    return $container;
}

/**
 * Stand in for every outside MCP server: it offers `$tools` (name => read-only), answers each call
 * with `$answer`, or throws it, and records each call's url, token, tool and arguments in `calls`.
 *
 * @param  array<string, bool>  $tools
 */
function fakeMcpConnectionServer(array $tools = ['search_orders' => true, 'cancel_order' => false], ToolResult|Throwable|null $answer = null): McpConnectionClient
{
    $fake = new class($tools, $answer) extends McpConnectionClient
    {
        /** @var list<array{url: string, token: string|null, tool: string, arguments: array<string, mixed>}> */
        public array $calls = [];

        public ?Throwable $listFailure = null;

        /**
         * @param  array<string, bool>  $tools
         */
        public function __construct(public array $tools, private readonly ToolResult|Throwable|null $answer) {}

        public function listTools(string $url, ?string $token): array
        {
            if ($this->listFailure !== null) {
                throw $this->listFailure;
            }

            return collect($this->tools)
                ->map(fn (bool $isReadOnly, string $name): McpClientTool => McpClientTool::from(null, [
                    'name' => $name,
                    'description' => "The {$name} tool.",
                    'inputSchema' => ['type' => 'object', 'properties' => ['id' => ['type' => 'string']]],
                    'annotations' => $isReadOnly ? ['readOnlyHint' => true] : [],
                ]))
                ->values()
                ->all();
        }

        public function callTool(string $url, ?string $token, string $tool, array $arguments): ToolResult
        {
            $this->calls[] = compact('url', 'token', 'tool', 'arguments');

            if ($this->answer instanceof Throwable) {
                throw $this->answer;
            }

            return $this->answer ?? ToolResult::from(['content' => [['type' => 'text', 'text' => "Answer from {$tool}"]]]);
        }
    };

    app()->instance(McpConnectionClient::class, $fake);

    return $fake;
}

/**
 * `codingAgentFixture()`'s agent as a general agent, moved to the person's OpenRouter API machine.
 *
 * @return array<string, mixed>
 */
function apiMachineFixture(): array
{
    Http::fake(['openrouter.ai/api/v1/key' => Http::response(['data' => ['label' => 'kviqi']])]);
    $fixture = codingAgentFixture(withRepository: false, kind: AgentKind::General);
    $fixture['machine'] = app(AddApiRuntime::class)->handle($fixture['user'], AddApiRuntimeData::from([
        'provider' => AiProvider::OpenRouter->value,
        'api_key' => 'sk-or-secret',
        'default_model' => 'anthropic/claude-sonnet-5.5',
    ]));
    $fixture['agent']->update(['runtime_id' => $fixture['machine']->id, 'tool' => AddApiRuntime::TOOL, 'model' => null]);

    return $fixture;
}

/**
 * Queues a run of the fixture's agent on its task and runs it, as the `agents` worker would.
 *
 * @param  array<string, mixed>  $fixture
 */
function runOnApiMachine(array $fixture): AiRun
{
    Queue::fake();
    $run = startCodingRun($fixture);
    app(RunApiAgent::class)->handle($run);

    return $run->fresh();
}

/**
 * A stack with an admin, a member's agent Frank on his own runtime, and an outside server offering
 * a read-only `search_orders` and a writing `cancel_order`.
 *
 * @return array<string, mixed>
 */
function connectionFixture(): array
{
    $fixture = agentTaskFixture(fn (array $fixture): User => User::factory()->create(['stack_id' => $fixture['stack']->id]));
    $fixture['admin'] = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['server'] = fakeMcpConnectionServer();
    config(['services.mcp_connections.allow_private_addresses' => true]);

    return $fixture;
}

/**
 * @param  array<string, mixed>  $fixture
 */
function addShippingConnection(array $fixture, ?string $token = 'ship-secret'): AiConnection
{
    return app(AddConnection::class)->handle($fixture['admin'], SaveConnectionData::from([
        'name' => 'Shipping service',
        'url' => 'https://shipping.example.com/mcp',
        'token' => $token,
    ]));
}

/**
 * Greptile for a review request on acme/web: it knows the repository as 104829, starts review
 * rev_2, and lists rev_2 with `$listedStatus` as the newest review, or does not answer that when it
 * is null. The repository lookup and the start each fail once first when asked to, so a second
 * try succeeds.
 */
function fakeGreptileReviewRequest(bool $repositoryUnknownOnce = false, bool $startFailsOnce = false, ?string $listedStatus = 'COMPLETED'): void
{
    $repositories = Http::sequence();

    if ($repositoryUnknownOnce) {
        $repositories->push(['items' => [], 'nextCursor' => null]);
    }

    $starts = Http::sequence();

    if ($startFailsOnce) {
        $starts->push(['type' => 'merge_request_not_open'], 422);
    }

    $review = ['id' => 'rev_2', 'status' => 'PENDING', 'skipReason' => null, 'failureReason' => null, 'result' => null];

    Http::fake([
        'api.greptile.com/v1/repositories*' => $repositories->whenEmpty(Http::response([
            'items' => [['id' => '104829', 'name' => 'acme/web', 'scm' => 'github', 'remoteUrl' => 'github.com/acme/web']],
            'nextCursor' => null,
        ])),
        'api.greptile.com/v1/code-reviews?*' => $listedStatus === null
            ? Http::response(status: 503)
            : Http::response(['items' => [[...$review, 'status' => $listedStatus]], 'nextCursor' => null]),
        'api.greptile.com/v1/code-reviews' => $starts->whenEmpty(Http::response($review, 201)),
    ]);
}
