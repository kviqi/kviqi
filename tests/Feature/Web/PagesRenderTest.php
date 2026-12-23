<?php

use App\Actions\SprintSeries\CreateSprintSeries;
use App\Actions\SprintSeries\Data\CreateSprintSeriesData;
use App\Enums\AgentApprovalStatus;
use App\Enums\AgentRunStatus;
use App\Enums\ContainerVisibility;
use App\Enums\ConversationMessageKind;
use App\Models\AiAgent;
use App\Models\AiApproval;
use App\Models\AiFollowUp;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRunEvent;
use App\Models\Container;
use App\Models\ContainerBrief;
use App\Models\ContainerSavedView;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\DeviceSignIn;
use App\Models\SprintSeries;
use App\Models\StackAiSetting;
use App\Models\StackInvite;
use App\Models\StandupNote;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskCommentMention;
use App\Models\TaskCommentReaction;
use App\Models\TaskContainerPlacement;
use App\Models\Team;
use App\Models\Todo;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A stack with everything its pages show: a container with tasks, subtasks, tags, comments and a
 * saved view, a sprint series, a second container the task is placed in, and for both the stack
 * admin and the plain member their own todos, agent, runs, approvals, conversation, token and
 * standup.
 *
 * @return array<string, mixed>
 */
function pagesRenderWorld(): array
{
    $world = taskFixture();
    $stack = $world['stack'];
    $admin = $world['user'];
    $member = User::factory()->create(['stack_id' => $stack->id]);
    $container = $world['container'];
    $container->users()->attach($member);

    $team = Team::factory()->create(['stack_id' => $stack->id]);
    $task = Task::factory()->for($container)->for($world['open'], 'status')->detailed()->withPriority()->withRoi()->create(['team_id' => $team->id]);
    $task->assignees()->attach([$admin->id, $member->id]);
    $task->stakeholders()->attach($member->id);
    Task::factory()->for($container)->for($world['open'], 'status')->create(['parent_task_id' => $task->id, 'sort_order' => 0]);
    Task::factory()->for($container)->for($world['done'], 'status')->create(['parent_task_id' => $task->id, 'sort_order' => 1]);
    Task::factory()->for($container)->for($world['done'], 'status')->create();

    $tag = Tag::factory()->create(['container_id' => $container->id]);
    $task->tags()->attach($tag);

    $comment = TaskComment::factory()->create(['task_id' => $task->id, 'user_id' => $admin->id]);
    TaskComment::factory()->reply($comment)->create(['user_id' => $member->id]);
    TaskCommentReaction::factory()->create(['task_comment_id' => $comment->id, 'user_id' => $member->id]);
    TaskCommentMention::factory()->create(['task_comment_id' => $comment->id, 'mentioned_user_id' => $member->id]);

    $savedView = ContainerSavedView::factory()->create(['container_id' => $container->id]);
    ContainerBrief::factory()->create(['stack_id' => $stack->id, 'container_id' => $container->id, 'user_id' => $admin->id]);

    $secondary = secondaryTaskContainerFixture($stack);
    $secondary['container']->update(['visibility' => ContainerVisibility::Stack]);
    TaskContainerPlacement::factory()->create([
        'task_id' => $task->id,
        'container_id' => $secondary['container']->id,
        'status_id' => $secondary['open']->id,
    ]);

    $seriesData = app(CreateSprintSeries::class)->handle($admin, CreateSprintSeriesData::from([
        'name' => 'Product sprints '.uniqid(),
        'status_set_key' => $world['set']->key,
        'start_date' => now()->subDays(3)->toDateString(),
        'length_days' => 14,
        'first_sprint_name' => 'Sprint 1',
    ]));
    $series = SprintSeries::query()->where('public_id', $seriesData->public_id)->firstOrFail();
    $series->containers()->update(['visibility' => ContainerVisibility::Stack->value]);
    $sprint = $series->latestSprint()->firstOrFail();
    $backlog = $series->backlogContainer()->firstOrFail();
    Task::factory()->for($sprint)->for($world['open'], 'status')->create();
    Task::factory()->for($backlog)->for($world['open'], 'status')->create();

    StackAiSetting::factory()->create(['stack_id' => $stack->id]);
    StackInvite::factory()->create(['stack_id' => $stack->id, 'invited_by' => $admin->id]);
    $deviceSignIn = DeviceSignIn::factory()->create();

    return [
        ...$world,
        'member' => $member,
        'task' => $task,
        'savedView' => $savedView,
        'sprint' => $sprint,
        'backlog' => $backlog,
        'series' => $series,
        'secondaryContainer' => $secondary['container'],
        'deviceCode' => $deviceSignIn->user_code,
        'admin' => $admin,
        'adminOwn' => pagesRenderPersonalWorld($admin, $task, $comment, $world),
        'memberOwn' => pagesRenderPersonalWorld($member, $task, $comment, $world),
    ];
}

/**
 * One person's own things: todos, an agent with runs, approvals and follow-ups, their
 * conversation with that agent, an API token and a standup.
 *
 * @param  array<string, mixed>  $world
 * @return array{todo: Todo, conversation: Conversation, run: AiRun, agent: AiAgent}
 */
function pagesRenderPersonalWorld(User $person, Task $task, TaskComment $comment, array $world): array
{
    $todo = Todo::factory()->linkedToTask($task)->create(['user_id' => $person->id]);
    Todo::factory()->linkedToComment($comment)->create(['user_id' => $person->id]);
    Todo::factory()->completed()->create(['user_id' => $person->id]);

    $agent = AiAgent::factory()->ownedBy($person)->create(['name' => 'Agent of '.$person->name]);
    $conversation = Conversation::factory()->between($person, $agent->user)->create();

    $run = AiRun::factory()->create([
        'stack_id' => $person->stack_id,
        'agent_id' => $agent->id,
        'requested_by' => $person->id,
        'task_id' => $task->id,
        'runtime_id' => $agent->runtime_id,
        'status' => AgentRunStatus::Succeeded,
    ]);
    $attempt = AiRunAttempt::factory()->forRun($run)->finished()->create(['runtime_id' => $agent->runtime_id]);
    AiRunEvent::query()->insert([
        'stack_id' => $person->stack_id,
        'run_id' => $run->id,
        'attempt_id' => $attempt->id,
        'seq' => 1,
        'type' => 'message',
        'payload' => json_encode(['text' => 'Looked into it']),
        'created_at' => now(),
    ]);
    AiRun::factory()->create([
        'stack_id' => $person->stack_id,
        'agent_id' => $agent->id,
        'requested_by' => $person->id,
        'task_id' => $task->id,
        'runtime_id' => $agent->runtime_id,
        'status' => AgentRunStatus::Queued,
    ]);
    $conversationRun = AiRun::factory()->create([
        'stack_id' => $person->stack_id,
        'agent_id' => $agent->id,
        'requested_by' => $person->id,
        'conversation_id' => $conversation->id,
        'runtime_id' => $agent->runtime_id,
        'status' => AgentRunStatus::Succeeded,
    ]);

    $pending = AiApproval::factory()->forRun($run)->createSubtasks($task)->create();
    AiApproval::factory()->forRun($run)->changeTaskStatus($task, $world['done'])->decided(AgentApprovalStatus::Approved)->create();
    AiFollowUp::factory()->forAgent($agent)->create(['task_id' => $task->id, 'conversation_id' => $conversation->id]);

    ConversationMessage::factory()->from($person, $conversation)->create();
    ConversationMessage::factory()->from($agent->user, $conversation)->create(['run_id' => $conversationRun->id]);
    ConversationMessage::factory()->from($agent->user, $conversation)->question()->create(['task_id' => $task->id, 'run_id' => $run->id]);
    ConversationMessage::factory()->from($agent->user, $conversation)->create([
        'kind' => ConversationMessageKind::Approval,
        'approval_id' => $pending->id,
        'run_id' => $run->id,
        'task_id' => $task->id,
    ]);

    $person->createToken('Laptop '.uniqid());
    StandupNote::factory()->create(['stack_id' => $person->stack_id, 'user_id' => $person->id]);

    return compact('todo', 'conversation', 'run', 'agent');
}

/**
 * The route parameters for a page, read from the world. `own.*` keys are the viewer's own things.
 *
 * @param  array<string, mixed>  $world
 * @param  array<string, string>  $parameters
 * @return array<string, mixed>
 */
function pagesRenderParameters(array $world, string $viewer, array $parameters): array
{
    $world['own'] = $world[$viewer.'Own'];

    return array_map(function (string $key) use ($world): mixed {
        $value = data_get($world, $key);

        return $value instanceof Container || $value instanceof Task || $value instanceof Todo
            || $value instanceof Conversation || $value instanceof AiRun || $value instanceof ContainerSavedView
            || $value instanceof AiAgent || $value instanceof SprintSeries
            ? $value->getRouteKey()
            : $value;
    }, $parameters);
}

dataset('viewers', [
    'as a stack admin' => 'admin',
    'as a plain member' => 'member',
]);

dataset('pages', [
    'dashboard' => ['dashboard', [], 'dashboard'],
    'container tasks' => ['containers.tasks', ['container' => 'container'], 'containers/tasks'],
    'container tasks with subtasks and done' => ['containers.tasks', ['container' => 'container', 'include_subtasks' => 'trueValue', 'include_done' => 'trueValue'], 'containers/tasks'],
    'container tasks in a saved view' => ['containers.tasks', ['container' => 'container', 'view' => 'savedView'], 'containers/tasks'],
    'secondary container tasks' => ['containers.tasks', ['container' => 'secondaryContainer'], 'containers/tasks'],
    'sprint tasks' => ['containers.tasks', ['container' => 'sprint'], 'containers/tasks'],
    'sprint backlog tasks' => ['containers.tasks', ['container' => 'backlog'], 'containers/tasks'],
    'container settings' => ['containers.settings', ['container' => 'container'], 'containers/settings/index'],
    'container status set settings' => ['containers.settings.status-set', ['container' => 'container'], 'containers/settings/status-set'],
    'container delete settings' => ['containers.settings.delete', ['container' => 'container'], 'containers/settings/delete'],
    'sprint backlog delete settings' => ['containers.settings.delete', ['container' => 'backlog'], 'containers/settings/delete'],
    'sprint series settings' => ['sprint-series.settings', ['sprintSeries' => 'series'], 'sprint-series/settings'],
    'task' => ['tasks.show', ['task' => 'task'], 'tasks/show'],
    'agents' => ['agents.index', [], 'agents/index'],
    'agent' => ['agents.show', ['agent' => 'own.agent'], 'agents/show'],
    'inbox' => ['inbox.index', [], 'inbox/index'],
    'inbox conversation' => ['inbox.show', ['conversation' => 'own.conversation'], 'inbox/show'],
    'for you' => ['for-you.index', [], 'for-you/index'],
    'todo' => ['todos.show', ['todo' => 'own.todo'], 'todos/show'],
    'status sets' => ['status-sets.index', [], 'status-sets/index'],
    'device sign-in' => ['device.show', [], 'device/approve'],
    'device sign-in with a pending code' => ['device.show', ['code' => 'deviceCode'], 'device/approve'],
    'runtimes' => ['runtimes.index', [], 'stack-settings/runtimes'],
    'runtimes with a pairing code' => ['runtimes.index', ['code' => 'deviceCode'], 'stack-settings/runtimes'],
    'profile settings' => ['profile.edit', [], 'settings/profile'],
    'security settings' => ['security.edit', [], 'settings/security'],
    'appearance settings' => ['appearance.edit', [], 'settings/appearance'],
    'interface settings' => ['interface.edit', [], 'settings/interface'],
]);

dataset('json endpoints', [
    'task subtasks' => ['tasks.subtasks.index', ['task' => 'task']],
    'task comments' => ['tasks.comments.index', ['task' => 'task']],
    'task agent panel' => ['tasks.agent-runs.index', ['task' => 'task']],
    'agent run events' => ['agent-runs.events', ['run' => 'own.run']],
    'container tags' => ['tags.index', ['container' => 'container']],
    'search' => ['search.show', ['q' => 'task.title']],
    'empty search' => ['search.show', []],
]);

dataset('redirects', [
    'settings' => ['/settings', '/settings/profile'],
    'old AI settings' => ['/settings/ai', '/stack-settings/ai'],
    'stack settings' => ['/stack-settings', '/stack-settings/ai'],
    'old agents settings' => ['/stack-settings/agents', '/agents'],
    'onboarding for someone with a stack' => ['/onboarding', '/dashboard'],
]);

dataset('guest pages', [
    'home' => ['/', 'welcome'],
    'login' => ['/login', 'auth/login'],
    'register' => ['/register', 'auth/register'],
    'forgot password' => ['/forgot-password', 'auth/forgot-password'],
    'reset password' => ['/reset-password/some-token?email=someone@example.com', 'auth/reset-password'],
]);

it('renders the page', function (string $routeName, array $parameters, string $component, string $viewer): void {
    $world = [...pagesRenderWorld(), 'trueValue' => '1'];

    $this->actingAs($world[$viewer])
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route($routeName, pagesRenderParameters($world, $viewer, $parameters)))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with('pages')->with('viewers');

it('shows done tasks by the container\'s default unless the URL says otherwise', function (bool $default, array $query, bool $isShown): void {
    $world = taskFixture();
    $world['container']->update(['show_done_by_default' => $default]);
    Task::factory()->for($world['container'])->for($world['done'], 'status')->create();

    if (isset($query['view'])) {
        $query['view'] = ContainerSavedView::factory()->create(['container_id' => $world['container']->id])->public_id;
    }

    $this->actingAs($world['user'])
        ->get(route('containers.tasks', ['container' => $world['container']->public_id, ...$query]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('include_done', $isShown)
            ->has('tasks', $isShown ? 1 : 0));
})->with([
    'default on' => [true, [], true],
    'default on, hidden in the URL' => [true, ['include_done' => '0'], false],
    'default on, in a saved view' => [true, ['view' => 'saved'], true],
    'default on, in a saved view, hidden in the URL' => [true, ['view' => 'saved', 'include_done' => '0'], false],
    'default off' => [false, [], false],
    'default off, shown in the URL' => [false, ['include_done' => '1'], true],
]);

it('returns the JSON a page loads', function (string $routeName, array $parameters, string $viewer): void {
    $world = pagesRenderWorld();

    $this->actingAs($world[$viewer])
        ->getJson(route($routeName, pagesRenderParameters($world, $viewer, $parameters)))
        ->assertOk();
})->with('json endpoints')->with('viewers');

it('returns the todos as JSON when asked for JSON', function (string $viewer): void {
    $world = pagesRenderWorld();

    $this->actingAs($world[$viewer])
        ->getJson(route('todos.index', ['include_completed' => 1, 'include_snoozed' => 1]))
        ->assertOk()
        ->assertJsonCount(3);
})->with('viewers');

it('redirects to the page that replaced it', function (string $from, string $to, string $viewer): void {
    $world = pagesRenderWorld();

    $this->actingAs($world[$viewer])
        ->get($from)
        ->assertRedirect($to);
})->with('redirects')->with('viewers');

it('renders the stack AI settings for a stack admin and forbids a plain member', function (): void {
    $world = pagesRenderWorld();

    $this->actingAs($world['admin'])
        ->get(route('ai-settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('stack-settings/ai'));

    $this->actingAs($world['member'])
        ->get(route('ai-settings.edit'))
        ->assertForbidden();
});

it('renders onboarding with pending invites for someone without a stack', function (): void {
    $person = User::factory()->create(['stack_id' => null]);
    StackInvite::factory()->create(['email' => $person->email]);

    $this->actingAs($person)
        ->get(route('onboarding.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('onboarding/index')->has('invites', 1));
});

it('renders the email verification notice for an unverified person', function (): void {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/verify-email'));
});

it('renders the password confirmation page', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/confirm-password'));
});

it('renders the guest page', function (string $url, string $component): void {
    $this->get($url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with('guest pages');
