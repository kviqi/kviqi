<?php

use App\Actions\Agent\Data\UpdateAgentData;
use App\Actions\Agent\GetAgent;
use App\Actions\Agent\UpdateAgent;
use App\Actions\AgentQuestion\Data\StartAgentWorkData;
use App\Actions\AgentQuestion\StartAgentWork;
use App\Actions\AgentRun\CancelAgentRun;
use App\Actions\AgentRun\GetTaskAgentPanel;
use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Actions\Task\ChangeTaskStatus;
use App\Actions\Task\Data\ChangeTaskStatusData;
use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\SyncTaskAssignees;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Actions\TaskComment\DeleteTaskComment;
use App\Enums\ActivityKind;
use App\Enums\AgentKind;
use App\Enums\AgentRunPurpose;
use App\Enums\AgentRunStatus;
use App\Enums\GatewayTool;
use App\Enums\RuntimeKind;
use App\Enums\TaskAgentState;
use App\Enums\TaskCommentAgentKind;
use App\Models\AiRun;
use App\Models\AiRuntime;
use App\Models\AiTaskAgentState;
use App\Models\Status;
use App\Models\TaskComment;
use App\Models\Todo;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;

/**
 * Frank from `codingAgentFixture()`, set to plan first, on a runtime of this version.
 *
 * @return array<string, mixed>
 */
function planFirstFixture(string $daemonVersion = QueueAgentRun::PLANNING_RUNTIME_VERSION): array
{
    $fixture = codingAgentFixture();
    $fixture['agent']->update(['plan_first' => true]);
    AiRuntime::query()->whereKey($fixture['agent']->runtime_id)->update(['daemon_version' => $daemonVersion]);

    return $fixture;
}

/**
 * Assign the fixture's task to Frank, with this override of his plan-first setting.
 *
 * @param  array<string, mixed>  $fixture
 */
function assignWithPlanFirst(array $fixture, ?bool $planFirst): void
{
    app(SyncTaskAssignees::class)->handle($fixture['task'], SyncTaskAssigneesData::validateAndCreate([
        'container_public_id' => $fixture['container']->public_id,
        'assignee_emails' => [$fixture['agent']->user->email],
        'plan_first' => $planFirst,
    ]), $fixture['user']);
}

/**
 * Assign the task to Frank and let his planning run finish with a plan. Returns the plan comment.
 *
 * @param  array<string, mixed>  $fixture
 */
function plannedTask(array $fixture): TaskComment
{
    assignTaskToFixtureAgent($fixture);
    finishRun($fixture, AgentRunStatus::Succeeded, 'Use SQLite, in config/database.php. Which driver in production?');

    return TaskComment::query()->where('task_id', $fixture['task']->id)->where('agent_kind', TaskCommentAgentKind::Plan)->sole();
}

/**
 * A reply in the plan's thread.
 *
 * @param  array<string, mixed>  $fixture
 */
function replyToPlan(array $fixture, User $author, string $body = 'MySQL in production.'): TaskComment
{
    $plan = TaskComment::query()->where('task_id', $fixture['task']->id)->where('agent_kind', TaskCommentAgentKind::Plan)->sole();

    return app(CreateTaskComment::class)->create($author, $fixture['task'], CreateTaskCommentData::from(['body' => $body, 'parent_public_id' => $plan->public_id]));
}

/**
 * A top-level comment tagging Frank.
 *
 * @param  array<string, mixed>  $fixture
 */
function tagFrank(array $fixture, User $author): TaskComment
{
    return app(CreateTaskComment::class)->create($author, $fixture['task'], CreateTaskCommentData::from([
        'body' => '@Frank what about caching?',
        'mentioned_user_emails' => [$fixture['agent']->user->email],
    ]));
}

/**
 * @param  array<string, mixed>  $fixture
 */
function planningState(array $fixture): ?AiTaskAgentState
{
    return AiTaskAgentState::query()->where('task_id', $fixture['task']->id)->where('agent_id', $fixture['agent']->id)->first();
}

/**
 * @param  array<string, mixed>  $fixture
 */
function startWork(array $fixture, ?User $user = null): AiRun
{
    return app(StartAgentWork::class)->handle($user ?? $fixture['user'], $fixture['task'], StartAgentWorkData::from(['agent_public_id' => $fixture['agent']->public_id]));
}

describe('starting with a plan', function (): void {
    it('plans instead of working when a coding agent set to plan first is assigned, reading the code on a new runtime', function (): void {
        $fixture = planFirstFixture();

        assignTaskToFixtureAgent($fixture);

        $run = agentRuns($fixture)->sole();
        expect($run->purpose)->toBe(AgentRunPurpose::Plan);
        expect($run->prompt)->toBe(QueueAgentRun::PLAN_PROMPT);
        expect($run->context_snapshot['repository']['name'])->toBe('acme/web');
        expect($run->context_snapshot['plan'])->toBe(['branch' => 'kviqi/'.$fixture['task']->public_id]);
        expect($run->context_snapshot)->not->toHaveKeys(['branch', 'pull_request']);

        $state = planningState($fixture);
        expect($state->state)->toBe(TaskAgentState::Planning);
        expect($state->comment_id)->toBeNull();
        expect($state->run_id)->toBe($run->id);
        expect(app(GetTaskAgentPanel::class)->handle($fixture['user'], $fixture['task'])->agent_states[0]->comment_public_id)->toBeNull();
    });

    it('sends an older runtime, or one with no version it can read, no repository, and says it can\'t see the code', function (?string $daemonVersion): void {
        $fixture = planFirstFixture('0.1.0');
        AiRuntime::query()->whereKey($fixture['agent']->runtime_id)->update(['daemon_version' => $daemonVersion]);

        assignTaskToFixtureAgent($fixture);

        $run = agentRuns($fixture)->sole();
        expect($run->purpose)->toBe(AgentRunPurpose::Plan);
        expect($run->context_snapshot)->not->toHaveKeys(['repository', 'plan', 'branch', 'pull_request']);
        expect($run->prompt)->toContain(QueueAgentRun::PLAN_WITHOUT_CODE_NOTE);
    })->with(['older' => '0.8.4', 'none' => null, 'not a version' => 'dev']);

    it('plans when the assignment asks to, though the agent is not set to', function (): void {
        $fixture = planFirstFixture();
        $fixture['agent']->update(['plan_first' => false]);

        assignWithPlanFirst($fixture, true);

        expect(agentRuns($fixture)->sole()->purpose)->toBe(AgentRunPurpose::Plan);
    });

    it('works straight away when the assignment says not to plan, though the agent is set to', function (): void {
        $fixture = planFirstFixture();

        assignWithPlanFirst($fixture, false);

        $run = agentRuns($fixture)->sole();
        expect($run->purpose)->toBe(AgentRunPurpose::Work);
        expect($run->context_snapshot['branch'])->toBe('kviqi/'.$fixture['task']->public_id);
    });

    it('never plans on Cursor Cloud', function (): void {
        Queue::fake();
        $fixture = planFirstFixture();
        AiRuntime::query()->whereKey($fixture['agent']->runtime_id)->update(['kind' => RuntimeKind::CursorCloud]);

        assignWithPlanFirst($fixture, true);

        expect(agentRuns($fixture)->sole()->purpose)->toBe(AgentRunPurpose::Work);
        expect(app(GetAgent::class)->handle($fixture['user'], $fixture['agent']->fresh())->can_plan_first)->toBeFalse();
    });

    it('gives a planning run only the read tools and add_task_comment', function (): void {
        $fixture = planFirstFixture();
        assignTaskToFixtureAgent($fixture);

        $tools = syncAgentRuntime($fixture)->claims[0]->gateway->tools;

        expect($tools)->toContain(GatewayTool::GetTask->value, GatewayTool::AddTaskComment->value);
        expect($tools)->not->toContain(GatewayTool::AskOnTask->value, GatewayTool::ProposeSubtasks->value, GatewayTool::SendMessage->value, GatewayTool::ChangeTaskStatus->value);
        expect(agentRuns($fixture)->sole()->prompt)->not->toContain('ask_on_task');
    });

    it('keeps the setting on the agent, unchanged when an update leaves it out', function (): void {
        $fixture = planFirstFixture();
        $agent = $fixture['agent']->fresh('runtime');

        $data = app(UpdateAgent::class)->handle($fixture['user'], $agent, UpdateAgentData::from([
            'name' => 'Frank',
            'kind' => AgentKind::Coding,
            'active' => true,
            'runtime_public_id' => $agent->runtime->public_id,
            'tool' => $agent->tool,
        ]));

        expect($data->plan_first)->toBeTrue();
        expect($data->can_plan_first)->toBeTrue();
    });
});

describe('when the planning run ends', function (): void {
    it('ignores a pull request a planning run reports', function (): void {
        $fixture = planFirstFixture();
        assignTaskToFixtureAgent($fixture);

        syncAgentRuntime($fixture, attempts: [[
            'attempt' => syncAgentRuntime($fixture)->claims[0]->attempt,
            'state' => AgentRunStatus::Succeeded->value,
            'summary' => 'Use SQLite.',
            'pull_request_url' => 'https://github.com/acme/web/pull/7',
        ]]);

        expect(agentRuns($fixture)->sole()->pull_request_url)->toBeNull();
        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->sole()->body)->toBe('Use SQLite.');
    });

    it('posts the plan, waits for the person who assigned it, and tells them, with no todo or done move', function (): void {
        Notification::fake();
        $fixture = planFirstFixture();

        $plan = plannedTask($fixture);

        expect($plan->parent_id)->toBeNull();
        expect($plan->user_id)->toBe($fixture['agent']->user_id);

        $state = planningState($fixture);
        expect($state->state)->toBe(TaskAgentState::Planning);
        expect($state->comment_id)->toBe($plan->id);
        expect($state->waiting_for_user_id)->toBe($fixture['user']->id);

        expect(Todo::query()->where('user_id', $fixture['user']->id)->exists())->toBeFalse();
        expect($fixture['task']->fresh()->status_id)->not->toBe($fixture['done']->id);
        Notification::assertSentTo($fixture['user'], ActivityNotification::class, fn (ActivityNotification $note): bool => $note->kind === ActivityKind::AgentPlan
            && $note->title === 'Frank has a plan for Pick a database');

        $panelState = app(GetTaskAgentPanel::class)->handle($fixture['user'], $fixture['task'])->agent_states[0];
        expect($panelState->state)->toBe(TaskAgentState::Planning);
        expect($panelState->waiting_for_you)->toBeTrue();
        expect($panelState->comment_public_id)->toBe($plan->public_id);
    });

    it('moves the task into the agent\'s waiting lane', function (): void {
        $fixture = planFirstFixture();
        $waiting = Status::factory()->for($fixture['set'])->create(['key' => 'waiting', 'sort_order' => 2]);
        saveAgentLanes($fixture, $fixture['agent'], ['waiting_status_key' => 'waiting', 'done_status_key' => $fixture['done']->key]);

        plannedTask($fixture);

        expect($fixture['task']->fresh()->status_id)->toBe($waiting->id);
    });

    it('reports a failed planning run as usual and leaves no plan', function (): void {
        Notification::fake();
        $fixture = planFirstFixture();
        assignTaskToFixtureAgent($fixture);

        finishRun($fixture, AgentRunStatus::Failed, errorCode: 'timeout');

        $comment = TaskComment::query()->where('task_id', $fixture['task']->id)->sole();
        expect($comment->agent_kind)->toBeNull();
        expect(planningState($fixture))->toBeNull();
        Notification::assertSentTo($fixture['user'], ActivityNotification::class, fn (ActivityNotification $note): bool => $note->kind === ActivityKind::AgentFailed);
    });
});

describe('talking the plan through', function (): void {
    it('answers the person who assigned it in the plan\'s thread, and keeps planning', function (): void {
        $fixture = planFirstFixture();
        $plan = plannedTask($fixture);

        $reply = replyToPlan($fixture, $fixture['user']);

        $run = agentRuns($fixture)->latest('id')->first();
        expect($run->purpose)->toBe(AgentRunPurpose::Plan);
        expect($run->comment_id)->toBe($reply->id);
        expect($run->prompt)->toStartWith(QueueAgentRun::PLAN_REPLY_PROMPT);
        expect(array_column($run->context_snapshot['thread'], 'body'))->toBe([$plan->body, 'MySQL in production.']);
        expect(planningState($fixture)->run_id)->toBe($run->id);

        finishRun($fixture, AgentRunStatus::Succeeded, 'Then MySQL it is.');

        $answer = TaskComment::query()->where('task_id', $fixture['task']->id)->where('body', 'Then MySQL it is.')->sole();
        expect($answer->parent_id)->toBe($plan->id);
        expect($answer->agent_kind)->toBeNull();
        expect(planningState($fixture)->state)->toBe(TaskAgentState::Planning);
        expect(planningState($fixture)->comment_id)->toBe($plan->id);
    });

    it('treats anyone else\'s reply as an ordinary comment', function (): void {
        $fixture = planFirstFixture();
        plannedTask($fixture);

        replyToPlan($fixture, User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]));

        expect(agentRuns($fixture)->count())->toBe(1);
    });

    it('plans on, rather than working, when anyone who may use the agent tags it while planning', function (): void {
        $fixture = planFirstFixture();
        AiRuntime::query()->whereKey($fixture['agent']->runtime_id)->update(['is_shared' => true]);
        $fixture['agent']->update(['owner_user_id' => null]);
        plannedTask($fixture);
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);

        $tag = tagFrank($fixture, $admin);

        $run = agentRuns($fixture)->latest('id')->first();
        expect($run->comment_id)->toBe($tag->id);
        expect($run->purpose)->toBe(AgentRunPurpose::Plan);
        expect($run->requested_by)->toBe($admin->id);
        expect(planningState($fixture)->state)->toBe(TaskAgentState::Planning);
        expect(planningState($fixture)->waiting_for_user_id)->toBe($fixture['user']->id);
    });

    it('keeps a tag during the first planning run for when the plan is posted, and never starts coding', function (): void {
        $fixture = planFirstFixture();
        assignTaskToFixtureAgent($fixture);

        $tag = tagFrank($fixture, $fixture['user']);

        expect(agentRuns($fixture)->count())->toBe(1);
        expect(planningState($fixture)->answer_comment_id)->toBe($tag->id);

        finishRun($fixture, AgentRunStatus::Succeeded, 'Use SQLite.');

        $run = agentRuns($fixture)->latest('id')->first();
        expect(agentRuns($fixture)->count())->toBe(2);
        expect($run->purpose)->toBe(AgentRunPurpose::Plan);
        expect($run->comment_id)->toBe($tag->id);
        expect(planningState($fixture)->comment_id)->toBe(TaskComment::query()->where('task_id', $fixture['task']->id)->where('agent_kind', TaskCommentAgentKind::Plan)->value('id'));
    });

    it('keeps a tag during an answer in the thread for when that run ends', function (): void {
        $fixture = planFirstFixture();
        plannedTask($fixture);
        replyToPlan($fixture, $fixture['user']);

        $tag = tagFrank($fixture, $fixture['user']);

        expect(agentRuns($fixture)->count())->toBe(2);
        expect(planningState($fixture)->answer_comment_id)->toBe($tag->id);
    });

    it('forgets the plan and starts nothing when the agent can no longer plan', function (): void {
        Queue::fake();
        $fixture = planFirstFixture();
        plannedTask($fixture);
        AiRuntime::query()->whereKey($fixture['agent']->runtime_id)->update(['kind' => RuntimeKind::CursorCloud]);

        replyToPlan($fixture, $fixture['user']);

        expect(agentRuns($fixture)->count())->toBe(1);
        expect(planningState($fixture))->toBeNull();
    });

    it('leaves a planning agent alone when the task moves into a lane it listens on', function (): void {
        $fixture = planFirstFixture();
        $lane = Status::factory()->for($fixture['set'])->create(['key' => 'build', 'sort_order' => 2]);
        saveAgentLanes($fixture, $fixture['agent'], ['listen_status_key' => 'build']);
        plannedTask($fixture);

        $this->actingAs($fixture['user']);
        app(ChangeTaskStatus::class)->handle($fixture['task']->fresh(), ChangeTaskStatusData::from(['status_key' => $lane->key]), $fixture['user']);

        expect(agentRuns($fixture)->count())->toBe(1);
        expect(planningState($fixture))->not->toBeNull();
    });

    it('keeps a reply that comes while the agent is still answering, and answers it when that run ends', function (): void {
        $fixture = planFirstFixture();
        plannedTask($fixture);
        replyToPlan($fixture, $fixture['user']);

        $second = replyToPlan($fixture, $fixture['user'], 'And Redis for the cache.');

        expect(agentRuns($fixture)->count())->toBe(2);
        expect(planningState($fixture)->answer_comment_id)->toBe($second->id);

        finishRun($fixture, AgentRunStatus::Succeeded, 'Then MySQL it is.');

        $run = agentRuns($fixture)->latest('id')->first();
        expect(agentRuns($fixture)->count())->toBe(3);
        expect($run->comment_id)->toBe($second->id);
        expect($run->purpose)->toBe(AgentRunPurpose::Plan);
        expect(planningState($fixture)->answer_comment_id)->toBeNull();
    });

    it('keeps planning when an answer in the thread fails', function (): void {
        $fixture = planFirstFixture();
        plannedTask($fixture);
        replyToPlan($fixture, $fixture['user']);

        finishRun($fixture, AgentRunStatus::Failed, errorCode: 'timeout');

        expect(planningState($fixture)->state)->toBe(TaskAgentState::Planning);
    });
});

describe('starting the work', function (): void {
    it('starts a work run that sees the plan\'s thread, and forgets the plan', function (): void {
        $fixture = planFirstFixture();
        $plan = plannedTask($fixture);
        replyToPlan($fixture, $fixture['user']);
        finishRun($fixture, AgentRunStatus::Succeeded, 'Then MySQL it is.');

        $run = startWork($fixture);

        expect($run->purpose)->toBe(AgentRunPurpose::Work);
        expect($run->comment_id)->toBeNull();
        expect($run->prompt)->toStartWith(sprintf(StartAgentWork::PROMPT, $fixture['user']->name));
        expect(array_column($run->context_snapshot['thread'], 'body'))->toBe([$plan->body, 'MySQL in production.', 'Then MySQL it is.']);
        expect($run->context_snapshot['branch'])->toBe('kviqi/'.$fixture['task']->public_id);
        expect(planningState($fixture))->toBeNull();
    });

    it('lets only the person the plan waits for start the work, though others may use the agent', function (): void {
        $fixture = planFirstFixture();
        AiRuntime::query()->whereKey($fixture['agent']->runtime_id)->update(['is_shared' => true]);
        $fixture['agent']->update(['owner_user_id' => null]);
        plannedTask($fixture);

        expect(fn () => startWork($fixture, User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id])))
            ->toThrow(ValidationException::class, 'Frank has no plan for this task waiting for you.');
        expect(planningState($fixture))->not->toBeNull();
    });

    it('starts no work while the agent isn\'t planning, or is still answering', function (): void {
        $fixture = planFirstFixture();
        assignTaskToFixtureAgent($fixture);

        expectValidationError(fn () => startWork($fixture), 'agent_public_id');

        finishRun($fixture, AgentRunStatus::Succeeded, 'Use SQLite.');
        replyToPlan($fixture, $fixture['user']);

        expectValidationError(fn () => startWork($fixture), 'agent_public_id');
    });
});

describe('forgetting the plan', function (): void {
    it('forgets the plan when the agent is removed from the task', function (): void {
        $fixture = planFirstFixture();
        plannedTask($fixture);

        app(SyncTaskAssignees::class)->handle($fixture['task'], SyncTaskAssigneesData::from([
            'container_public_id' => $fixture['container']->public_id,
            'assignee_emails' => [],
        ]), $fixture['user']);

        expect(planningState($fixture))->toBeNull();
    });

    it('keeps the plan when an answer in its thread is cancelled', function (): void {
        $fixture = planFirstFixture();
        plannedTask($fixture);
        replyToPlan($fixture, $fixture['user']);

        app(CancelAgentRun::class)->handle(agentRuns($fixture)->latest('id')->first());

        expect(planningState($fixture)->state)->toBe(TaskAgentState::Planning);
    });

    it('forgets the plan when the first planning run is cancelled', function (): void {
        $fixture = planFirstFixture();
        assignTaskToFixtureAgent($fixture);

        app(CancelAgentRun::class)->handle(agentRuns($fixture)->sole());

        expect(planningState($fixture))->toBeNull();
    });

    it('forgets the plan when someone starts the agent with their own instructions', function (): void {
        $fixture = planFirstFixture();
        plannedTask($fixture);

        $run = startCodingRun($fixture);

        expect($run->purpose)->toBe(AgentRunPurpose::Work);
        expect(planningState($fixture))->toBeNull();
    });

    it('forgets the plan when its comment is deleted', function (): void {
        $fixture = planFirstFixture();
        $plan = plannedTask($fixture);

        app(DeleteTaskComment::class)->handle($plan);

        expect(planningState($fixture))->toBeNull();
    });
});
