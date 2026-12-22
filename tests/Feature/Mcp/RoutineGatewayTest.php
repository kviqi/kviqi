<?php

use App\Actions\AgentApproval\ApproveAgentAction;
use App\Actions\AgentApproval\DenyAgentAction;
use App\Actions\AgentApproval\ProposeAgentAction;
use App\Actions\AgentGateway\Helpers\RunGatewayContext;
use App\Actions\AgentGateway\IssueRunToken;
use App\Actions\Routine\Data\RoutineEmailData;
use App\Actions\Routine\Data\UpdateRoutineData;
use App\Actions\Routine\DeleteRoutine;
use App\Actions\Routine\Helpers\RegrantRoutineRuns;
use App\Actions\Routine\ListRoutineRuns;
use App\Actions\Routine\UpdateRoutine;
use App\Enums\AgentApprovalKind;
use App\Enums\AgentApprovalStatus;
use App\Enums\AgentKind;
use App\Enums\AgentRunStatus;
use App\Enums\ContainerVisibility;
use App\Enums\GatewayTool;
use App\Enums\RoutineEmailSource;
use App\Enums\RoutineEmailState;
use App\Enums\RoutineEmailStatus;
use App\Enums\RoutinePermission;
use App\Mail\RoutineEmail;
use App\Mcp\Servers\AgentGatewayServer;
use App\Mcp\Tools\AddTaskComment;
use App\Mcp\Tools\ChangeTaskStatus;
use App\Mcp\Tools\GetContainer;
use App\Mcp\Tools\GetTask;
use App\Mcp\Tools\ProposeTasks;
use App\Mcp\Tools\RequestGreptileReview;
use App\Mcp\Tools\SaveProjectFile;
use App\Mcp\Tools\SendEmail;
use App\Mcp\Tools\SendMessage;
use App\Models\AiAgent;
use App\Models\AiApproval;
use App\Models\AiRoutine;
use App\Models\AiRoutineEmail;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRunToken;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ProjectFile;
use App\Models\StackGreptileSetting;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskPullRequest;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * A member's routine run on their general agent Rune: its scope is a project the member is
 * invited to, with a task in it. The stack also has a stack-wide project with a task, and a
 * project the member is invited to that is not the routine's scope. The run is live, its token
 * issued as a runtime's claim issues it, and this request acts for it.
 *
 * @param  array<string, RoutinePermission>  $permissions
 * @param  list<string>|null  $allowedRecipients
 * @return array<string, mixed>
 */
function routineGatewayFixture(array $permissions = [], bool $scoped = true, ?array $allowedRecipients = null): array
{
    $fixture = taskFixture();
    $fixture['owner'] = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Mia']);
    $fixture['container']->update(['visibility' => ContainerVisibility::Invited]);
    $fixture['container']->users()->attach($fixture['owner']);
    $fixture['task'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'In scope']);

    $stackWide = secondaryTaskContainerFixture($fixture['stack']);
    $stackWide['container']->update(['visibility' => ContainerVisibility::Stack]);
    $fixture['stackWide'] = $stackWide['container'];
    $fixture['stackWideTask'] = Task::factory()->for($stackWide['container'])->for($stackWide['open'], 'status')->create(['title' => 'Stack-wide']);

    $otherInvited = secondaryTaskContainerFixture($fixture['stack']);
    $otherInvited['container']->update(['visibility' => ContainerVisibility::Invited]);
    $otherInvited['container']->users()->attach($fixture['owner']);
    $fixture['otherInvited'] = $otherInvited['container'];

    $fixture['agent'] = AiAgent::factory()->ownedBy($fixture['owner'])->create(['kind' => AgentKind::General, 'name' => 'Rune']);
    $fixture['routine'] = AiRoutine::factory()
        ->forAgent($fixture['agent'])
        ->allowing($permissions)
        ->create(['container_id' => $scoped ? $fixture['container']->id : null, 'allowed_recipients' => $allowedRecipients]);
    $fixture['inbox'] = Conversation::factory()->between($fixture['owner'], $fixture['agent']->user)->create();
    $fixture['run'] = AiRun::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'agent_id' => $fixture['agent']->id,
        'requested_by' => $fixture['owner']->id,
        'runtime_id' => $fixture['agent']->runtime_id,
        'conversation_id' => $fixture['inbox']->id,
        'routine_id' => $fixture['routine']->id,
        'scope_container_id' => $fixture['routine']->container_id,
        'tool_modes' => $fixture['routine']->toolModes(),
        'allowed_recipients' => $allowedRecipients,
        'status' => AgentRunStatus::Running,
        'agent_snapshot' => ['name' => 'Rune', 'kind' => 'general'],
    ]);
    $attempt = AiRunAttempt::factory()->forRun($fixture['run'])->create();
    $fixture['tools'] = app(IssueRunToken::class)->handle($attempt, $fixture['run'])->tools;

    actForRoutineRun($fixture);

    return $fixture;
}

/**
 * Act for the fixture run's token as it is stored now, as the gateway middleware does on each request.
 *
 * @param  array<string, mixed>  $fixture
 */
function actForRoutineRun(array $fixture): void
{
    $token = AiRunToken::query()
        ->whereHas('attempt', fn ($attempt) => $attempt->where('run_id', $fixture['run']->id))
        ->sole()
        ->fresh(['attempt.run.agent.user', 'attempt.run.requester']);

    app(RunGatewayContext::class)->actFor($token);
    test()->actingAs($token->attempt->run->agent->user);
}

/**
 * The emails in the history of the fixture's run, as its owner sees them.
 *
 * @param  array<string, mixed>  $fixture
 * @return list<RoutineEmailData>
 */
function routineEmailHistory(array $fixture): array
{
    return app(ListRoutineRuns::class)->handle($fixture['owner'], $fixture['routine'])->runs[0]->emails;
}

/**
 * The messages in the owner's conversation with the agent, where proposals and outcomes are posted.
 *
 * @param  array<string, mixed>  $fixture
 */
function routineInboxMessageCount(array $fixture): int
{
    return ConversationMessage::query()->where('conversation_id', $fixture['inbox']->id)->count();
}

describe('the tools a routine\'s run gets', function (): void {
    it('gets no write tool whose action is off, and never schedules follow-ups', function (): void {
        $fixture = routineGatewayFixture();

        expect($fixture['tools'])->not->toContain(
            GatewayTool::AddTaskComment->value,
            GatewayTool::ProposeTasks->value,
            GatewayTool::ProposeSubtasks->value,
            GatewayTool::ChangeTaskStatus->value,
            GatewayTool::SendMessage->value,
            GatewayTool::ScheduleFollowUp->value,
        );
        expect($fixture['tools'])->toContain(GatewayTool::GetTask->value, GatewayTool::SearchWorkspace->value);
    });

    it('gets the tools of the actions its routine allows', function (): void {
        $fixture = routineGatewayFixture(['comment' => RoutinePermission::DoIt, 'tasks' => RoutinePermission::AskFirst, 'chat' => RoutinePermission::AskFirst]);

        expect($fixture['tools'])->toContain(
            GatewayTool::AddTaskComment->value,
            GatewayTool::ProposeTasks->value,
            GatewayTool::ProposeSubtasks->value,
            GatewayTool::SendMessage->value,
        );
        expect($fixture['tools'])->not->toContain(GatewayTool::ChangeTaskStatus->value);
    });

    it('gets no tools that act on tasks when its routine has no scope', function (): void {
        $fixture = routineGatewayFixture(['comment' => RoutinePermission::DoIt, 'chat' => RoutinePermission::DoIt], scoped: false);

        expect($fixture['tools'])->not->toContain(GatewayTool::AddTaskComment->value);
        expect($fixture['tools'])->toContain(GatewayTool::SendMessage->value);
    });

    it('leaves the tools of other runs as they were', function (): void {
        $run = AiRun::factory()->create(['agent_snapshot' => ['name' => 'Agent', 'kind' => 'general']]);
        $attempt = AiRunAttempt::factory()->forRun($run)->create();

        expect(app(IssueRunToken::class)->handle($attempt, $run)->tools)->toBe(GatewayTool::values(array_values(array_filter(GatewayTool::cases(), fn (GatewayTool $tool): bool => ! in_array($tool, [GatewayTool::SendEmail, GatewayTool::AskOnTask], true)))));
    });
});

describe('what a routine\'s run reaches', function (): void {
    it('reads its scope and the stack-wide projects, but no other project', function (): void {
        $fixture = routineGatewayFixture();

        AgentGatewayServer::tool(GetContainer::class, ['container' => $fixture['container']->public_id])->assertOk();
        AgentGatewayServer::tool(GetTask::class, ['task' => $fixture['stackWideTask']->public_id])->assertOk();
        AgentGatewayServer::tool(GetContainer::class, ['container' => $fixture['otherInvited']->public_id])
            ->assertHasErrors(['is visible to this run']);
    });

    it('writes only on tasks in its scope', function (): void {
        $fixture = routineGatewayFixture(['comment' => RoutinePermission::DoIt]);

        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $fixture['stackWideTask']->public_id, 'body' => 'Hi'])
            ->assertHasErrors(['is visible to this run']);
        expect(TaskComment::query()->where('task_id', $fixture['stackWideTask']->id)->exists())->toBeFalse();
    });
});

describe('Do it and Ask first', function (): void {
    it('posts a comment straight away when set to Do it', function (): void {
        $fixture = routineGatewayFixture(['comment' => RoutinePermission::DoIt]);

        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $fixture['task']->public_id, 'body' => 'Status: on track.'])
            ->assertOk()
            ->assertStructuredContentPath('status', 'done');

        $comment = TaskComment::query()->where('task_id', $fixture['task']->id)->sole();
        expect($comment->body)->toBe('Status: on track.');
        expect($comment->user_id)->toBe($fixture['agent']->user_id);
        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    });

    it('proposes a comment when set to Ask first, and posts it once the owner approves', function (): void {
        $fixture = routineGatewayFixture(['comment' => RoutinePermission::AskFirst]);

        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $fixture['task']->public_id, 'body' => 'Status: on track.'])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');

        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->exists())->toBeFalse();
        $approval = AiApproval::query()->where('run_id', $fixture['run']->id)->sole();
        expect($approval->kind)->toBe(AgentApprovalKind::AddTaskComment);
        expect($approval->requested_by)->toBe($fixture['owner']->id);

        $decided = app(ApproveAgentAction::class)->handle($fixture['owner'], $approval);

        expect($decided->status)->toBe(AgentApprovalStatus::Approved);
        expect($decided->body)->toBe('Status: on track.');
        $comment = TaskComment::query()->where('task_id', $fixture['task']->id)->sole();
        expect($comment->user_id)->toBe($fixture['agent']->user_id);
    });

    it('changes a status straight away when set to Do it, and lists it with the run', function (): void {
        $fixture = routineGatewayFixture(['statuses' => RoutinePermission::DoIt]);

        AgentGatewayServer::tool(ChangeTaskStatus::class, ['task' => $fixture['task']->public_id, 'status' => $fixture['done']->name])
            ->assertOk()
            ->assertStructuredContentPath('status', 'done');

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['done']->id);
        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
        expect(routineInboxMessageCount($fixture))->toBe(0);
    });

    it('does not count what it does straight away toward the proposals a run may make', function (): void {
        $fixture = routineGatewayFixture(['statuses' => RoutinePermission::DoIt, 'tasks' => RoutinePermission::AskFirst]);
        AiApproval::factory()->count(ProposeAgentAction::MAX_PER_RUN)->forRun($fixture['run'])->create();

        AgentGatewayServer::tool(ChangeTaskStatus::class, ['task' => $fixture['task']->public_id, 'status' => $fixture['done']->name])
            ->assertOk()
            ->assertStructuredContentPath('status', 'done');
        AgentGatewayServer::tool(ProposeTasks::class, ['container' => $fixture['container']->public_id, 'tasks' => [['title' => 'One more']]])
            ->assertHasErrors(['already proposed']);

        expect($fixture['task']->fresh()->status_id)->toBe($fixture['done']->id);
    });

    it('proposes tasks in its scope when set to Ask first, and refuses another project', function (): void {
        $fixture = routineGatewayFixture(['tasks' => RoutinePermission::AskFirst]);

        AgentGatewayServer::tool(ProposeTasks::class, ['container' => $fixture['container']->public_id, 'tasks' => [['title' => 'Follow up']]])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');
        AgentGatewayServer::tool(ProposeTasks::class, ['container' => $fixture['stackWide']->public_id, 'tasks' => [['title' => 'Elsewhere']]])
            ->assertHasErrors(['only in its scope']);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->count())->toBe(1);
        expect(Task::query()->where('container_id', $fixture['container']->id)->where('title', 'Follow up')->exists())->toBeFalse();
    });

    it('creates tasks straight away when set to Do it', function (): void {
        $fixture = routineGatewayFixture(['tasks' => RoutinePermission::DoIt]);

        AgentGatewayServer::tool(ProposeTasks::class, ['container' => $fixture['container']->public_id, 'tasks' => [['title' => 'Follow up']]])
            ->assertOk()
            ->assertStructuredContentPath('status', 'done')
            ->assertStructuredContentPath('approval_id', null)
            ->assertStructuredContentPath('result', 'Created 1 task');

        expect(Task::query()->where('container_id', $fixture['container']->id)->where('title', 'Follow up')->exists())->toBeTrue();
        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
        expect(routineInboxMessageCount($fixture))->toBe(0);
    });

    it('proposes a message to a channel the owner is in when set to Ask first, and sends it on approval', function (): void {
        $fixture = routineGatewayFixture(['chat' => RoutinePermission::AskFirst]);
        $channel = Conversation::factory()->channel($fixture['owner'])->create(['title' => 'launch']);

        AgentGatewayServer::tool(SendMessage::class, ['body' => 'Launch is on track.', 'conversation' => $channel->public_id])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');

        expect(ConversationMessage::query()->where('conversation_id', $channel->id)->exists())->toBeFalse();
        $approval = AiApproval::query()->where('run_id', $fixture['run']->id)->sole();
        expect($approval->kind)->toBe(AgentApprovalKind::SendMessage);

        $decided = app(ApproveAgentAction::class)->handle($fixture['owner'], $approval);

        expect($decided->recipient)->toBe('launch');
        $message = ConversationMessage::query()->where('conversation_id', $channel->id)->sole();
        expect($message->body)->toBe('Launch is on track.');
        expect($message->user_id)->toBe($fixture['agent']->user_id);
    });

    it('messages a person in the stack straight away when set to Do it', function (): void {
        $fixture = routineGatewayFixture(['chat' => RoutinePermission::DoIt]);
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        AgentGatewayServer::tool(SendMessage::class, ['body' => 'Your invoice is missing a date.', 'person' => $colleague->email])
            ->assertOk()
            ->assertStructuredContentPath('status', 'done');

        $conversation = Conversation::query()->where('pair_key', Conversation::pairKey($colleague, $fixture['agent']->user))->sole();
        expect(ConversationMessage::query()->where('conversation_id', $conversation->id)->sole()->body)->toBe('Your invoice is missing a date.');
    });

    it('refuses a channel the owner is not in, and a person outside the stack', function (): void {
        $fixture = routineGatewayFixture(['chat' => RoutinePermission::DoIt]);
        $notTheirs = Conversation::factory()->channel(User::factory()->create(['stack_id' => $fixture['stack']->id]))->create();
        $outsider = User::factory()->create();

        AgentGatewayServer::tool(SendMessage::class, ['body' => 'Hi', 'conversation' => $notTheirs->public_id])
            ->assertHasErrors(['not in a chat or channel with that id']);
        AgentGatewayServer::tool(SendMessage::class, ['body' => 'Hi', 'person' => $outsider->email])
            ->assertHasErrors(['Nobody with that email']);
    });

    it('refuses every action once its routine is deleted mid-run', function (): void {
        $fixture = routineGatewayFixture(['comment' => RoutinePermission::DoIt, 'chat' => RoutinePermission::DoIt]);

        app(DeleteRoutine::class)->handle($fixture['owner'], $fixture['routine']);
        actForRoutineRun($fixture);

        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $fixture['task']->public_id, 'body' => 'Hi'])
            ->assertHasErrors(['This run may not do that.']);
        AgentGatewayServer::tool(SendMessage::class, ['body' => 'Hi'])
            ->assertHasErrors(['This run may not do that.']);
        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->exists())->toBeFalse();
        AgentGatewayServer::tool(GetTask::class, ['task' => $fixture['task']->public_id])->assertOk();
    });

    it('refuses an action its owner turned off after the run started', function (): void {
        $fixture = routineGatewayFixture(['comment' => RoutinePermission::DoIt]);
        $routine = $fixture['routine'];

        app(UpdateRoutine::class)->handle($fixture['owner'], $routine, UpdateRoutineData::validateAndCreate([
            'agent_public_id' => $fixture['agent']->public_id,
            'name' => $routine->name,
            'instructions' => $routine->instructions,
            'schedule' => $routine->schedule,
            'container_public_id' => $fixture['container']->public_id,
            'permissions' => ['comment' => 'off'],
            'delivery' => $routine->delivery,
        ]));
        actForRoutineRun($fixture);

        expect($fixture['run']->fresh()->toolMode(GatewayTool::AddTaskComment))->toBe(RoutinePermission::Off);
        AgentGatewayServer::tool(AddTaskComment::class, ['task' => $fixture['task']->public_id, 'body' => 'Hi'])
            ->assertHasErrors(['This run may not do that.']);
        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->exists())->toBeFalse();
    });
});

describe('send_email', function (): void {
    beforeEach(function (): void {
        config(['mail.default' => 'smtp']);
        Mail::fake();
    });

    it('is never granted to a run without a routine, nor to a routine with Email off', function (): void {
        $run = AiRun::factory()->create(['agent_snapshot' => ['name' => 'Agent', 'kind' => 'general']]);
        $attempt = AiRunAttempt::factory()->forRun($run)->create();

        expect(app(IssueRunToken::class)->handle($attempt, $run)->tools)->not->toContain(GatewayTool::SendEmail->value);
        expect(routineGatewayFixture()['tools'])->not->toContain(GatewayTool::SendEmail->value);
    });

    it('is granted to a routine with Email on, even without a scope', function (): void {
        expect(routineGatewayFixture(['email' => RoutinePermission::AskFirst], scoped: false)['tools'])->toContain(GatewayTool::SendEmail->value);
    });

    it('sends straight away when set to Do it, and records it', function (): void {
        $fixture = routineGatewayFixture(['email' => RoutinePermission::DoIt]);

        AgentGatewayServer::tool(SendEmail::class, ['to' => ['anna@supplier.dk'], 'subject' => 'Invoice 42', 'body' => 'The **date** is missing.'])
            ->assertOk()
            ->assertStructuredContentPath('status', 'done');

        $email = AiRoutineEmail::query()->where('run_id', $fixture['run']->id)->sole();
        expect($email->status)->toBe(RoutineEmailStatus::Sent);
        expect($email->source)->toBe(RoutineEmailSource::SendEmail);
        expect($email->approval_id)->toBeNull();
        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
        Mail::assertSent(RoutineEmail::class, fn (RoutineEmail $mail): bool => $mail->hasTo('anna@supplier.dk')
            && $mail->hasReplyTo($fixture['owner']->email)
            && $mail->hasSubject('Invoice 42'));
    });

    it('proposes the email when set to Ask first, and sends it once the owner approves', function (): void {
        $fixture = routineGatewayFixture(['email' => RoutinePermission::AskFirst]);

        AgentGatewayServer::tool(SendEmail::class, ['to' => ['anna@supplier.dk'], 'subject' => 'Invoice 42', 'body' => 'The date is missing.'])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');

        $approval = AiApproval::query()->where('run_id', $fixture['run']->id)->sole();
        expect($approval->kind)->toBe(AgentApprovalKind::SendEmail);
        expect(AiRoutineEmail::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
        expect(routineEmailHistory($fixture)[0]->status)->toBe(RoutineEmailState::AwaitingApproval);
        Mail::assertNothingSent();

        $decided = app(ApproveAgentAction::class)->handle($fixture['owner'], $approval);

        expect($decided->recipient)->toBe('anna@supplier.dk');
        expect($decided->email_subject)->toBe('Invoice 42');
        expect($decided->body)->toBe('The date is missing.');
        $email = AiRoutineEmail::query()->where('run_id', $fixture['run']->id)->sole();
        expect($email->status)->toBe(RoutineEmailStatus::Sent);
        expect($email->approval_id)->toBe($approval->id);
        expect(routineEmailHistory($fixture))->toHaveCount(1);
        expect(routineEmailHistory($fixture)[0]->status)->toBe(RoutineEmailState::Sent);
        Mail::assertSent(RoutineEmail::class, fn (RoutineEmail $mail): bool => $mail->hasTo('anna@supplier.dk'));
    });

    it('shows a denied or expired email as denied, and sends nothing', function (): void {
        $fixture = routineGatewayFixture(['email' => RoutinePermission::AskFirst]);
        AgentGatewayServer::tool(SendEmail::class, ['to' => ['anna@supplier.dk'], 'subject' => 'Invoice 42', 'body' => 'Hi'])->assertOk();
        AgentGatewayServer::tool(SendEmail::class, ['to' => ['bo@supplier.dk'], 'subject' => 'Invoice 43', 'body' => 'Hi'])->assertOk();
        [$denied, $expired] = AiApproval::query()->where('run_id', $fixture['run']->id)->orderBy('id')->get()->all();

        app(DenyAgentAction::class)->handle($fixture['owner'], $denied);
        $expired->update(['expires_at' => now()->subMinute()]);

        expect(array_map(fn ($email) => $email->status, routineEmailHistory($fixture)))->toBe([RoutineEmailState::Denied, RoutineEmailState::Denied]);
        expect(AiRoutineEmail::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
        Mail::assertNothingSent();
    });

    it('sends nothing on approval when the allowed recipients changed since it was proposed', function (): void {
        $fixture = routineGatewayFixture(['email' => RoutinePermission::AskFirst]);
        AgentGatewayServer::tool(SendEmail::class, ['to' => ['anna@supplier.dk'], 'subject' => 'Invoice 42', 'body' => 'Hi'])->assertOk();
        $routine = $fixture['routine'];

        app(UpdateRoutine::class)->handle($fixture['owner'], $routine, UpdateRoutineData::validateAndCreate([
            'agent_public_id' => $fixture['agent']->public_id,
            'name' => $routine->name,
            'instructions' => $routine->instructions,
            'schedule' => $routine->schedule,
            'container_public_id' => $fixture['container']->public_id,
            'permissions' => ['email' => 'ask_first'],
            'delivery' => $routine->delivery,
            'allowed_recipients' => ['@acme.dk'],
        ]));

        $decided = app(ApproveAgentAction::class)->handle($fixture['owner'], AiApproval::query()->where('run_id', $fixture['run']->id)->sole());

        expect($decided->status)->toBe(AgentApprovalStatus::Failed);
        expect($decided->result_message)->toBe('The routine may no longer email anna@supplier.dk.');
        expect(AiRoutineEmail::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
        expect(routineEmailHistory($fixture)[0]->status)->toBe(RoutineEmailState::Failed);
        Mail::assertNothingSent();
    });

    it('emails only allowed recipients: addresses and whole domains, in any case', function (): void {
        $fixture = routineGatewayFixture(['email' => RoutinePermission::DoIt], allowedRecipients: ['boss@acme.dk', '@supplier.dk']);

        AgentGatewayServer::tool(SendEmail::class, ['to' => ['Anna@Supplier.dk', 'BOSS@acme.dk'], 'subject' => 'Hi', 'body' => 'Hi'])
            ->assertOk();
        AgentGatewayServer::tool(SendEmail::class, ['to' => ['anna@supplier.dk', 'eve@elsewhere.com', 'x@sub.supplier.dk'], 'subject' => 'Hi', 'body' => 'Hi'])
            ->assertHasErrors(['Your routine may not email eve@elsewhere.com, x@sub.supplier.dk. It may email only: boss@acme.dk, @supplier.dk.']);

        expect(AiRoutineEmail::query()->where('run_id', $fixture['run']->id)->count())->toBe(1);
    });

    it('gives runs in flight the routine\'s new allowed recipients, and no email once it is deleted', function (): void {
        $fixture = routineGatewayFixture(['email' => RoutinePermission::DoIt]);
        $routine = $fixture['routine'];

        app(UpdateRoutine::class)->handle($fixture['owner'], $routine, UpdateRoutineData::validateAndCreate([
            'agent_public_id' => $fixture['agent']->public_id,
            'name' => $routine->name,
            'instructions' => $routine->instructions,
            'schedule' => $routine->schedule,
            'container_public_id' => $fixture['container']->public_id,
            'permissions' => ['email' => 'do_it'],
            'delivery' => $routine->delivery,
            'allowed_recipients' => ['@Supplier.dk'],
        ]));
        actForRoutineRun($fixture);

        expect($fixture['run']->fresh()->allowed_recipients)->toBe(['@supplier.dk']);
        AgentGatewayServer::tool(SendEmail::class, ['to' => ['eve@elsewhere.com'], 'subject' => 'Hi', 'body' => 'Hi'])
            ->assertHasErrors(['Your routine may not email eve@elsewhere.com.']);

        app(DeleteRoutine::class)->handle($fixture['owner'], $routine->fresh());
        actForRoutineRun($fixture);

        AgentGatewayServer::tool(SendEmail::class, ['to' => ['anna@supplier.dk'], 'subject' => 'Hi', 'body' => 'Hi'])
            ->assertHasErrors(['This run may not do that.']);
        Mail::assertNothingSent();
    });

    it('refuses when this server has no mailer', function (): void {
        $fixture = routineGatewayFixture(['email' => RoutinePermission::DoIt]);
        config(['mail.default' => 'log']);

        AgentGatewayServer::tool(SendEmail::class, ['to' => ['anna@supplier.dk'], 'subject' => 'Hi', 'body' => 'Hi'])
            ->assertHasErrors(['no mailer set up']);
        expect(AiRoutineEmail::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    });
});

describe('saving files from a routine', function (): void {
    it('saves straight away with Files on Do it, in its scope only, by the agent for the owner', function (): void {
        Storage::fake();
        $fixture = routineGatewayFixture(['files' => RoutinePermission::DoIt]);

        expect($fixture['tools'])->toContain(GatewayTool::SaveProjectFile->value);
        AgentGatewayServer::tool(SaveProjectFile::class, ['project' => $fixture['container']->public_id, 'name' => 'digest.md', 'content' => 'This week: two tasks done.'])
            ->assertOk()
            ->assertStructuredContentPath('status', 'done');

        $file = ProjectFile::query()->where('container_id', $fixture['container']->id)->sole();
        expect($file->uploaded_by)->toBe($fixture['agent']->user_id);
        expect($file->requested_by)->toBe($fixture['owner']->id);

        AgentGatewayServer::tool(SaveProjectFile::class, ['project' => $fixture['stackWide']->public_id, 'name' => 'digest.md', 'content' => 'Elsewhere.'])
            ->assertHasErrors();
        expect(ProjectFile::query()->where('container_id', $fixture['stackWide']->id)->exists())->toBeFalse();
    });

    it('doesn\'t get the tool with Files off', function (): void {
        $fixture = routineGatewayFixture();

        expect($fixture['tools'])->not->toContain(GatewayTool::SaveProjectFile->value);
    });

    it('saves nothing when its Files was turned off before the approval', function (): void {
        Storage::fake();
        $fixture = routineGatewayFixture(['files' => RoutinePermission::AskFirst]);
        AgentGatewayServer::tool(SaveProjectFile::class, ['project' => $fixture['container']->public_id, 'name' => 'digest.md', 'content' => 'This week.'])
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending');
        $fixture['run']->update(['status' => AgentRunStatus::Succeeded]);
        $fixture['routine']->update(['permissions' => [...$fixture['routine']->permissions, 'files' => RoutinePermission::Off->value]]);

        $decided = app(ApproveAgentAction::class)->handle($fixture['owner'], AiApproval::query()->where('run_id', $fixture['run']->id)->sole());

        expect($decided->status)->toBe(AgentApprovalStatus::Failed);
        expect($decided->result_message)->toBe('This is no longer allowed for the agent\'s run.');
        expect(ProjectFile::query()->exists())->toBeFalse();
    });

    it('saves nothing when the routine\'s scope moved elsewhere before the approval', function (): void {
        Storage::fake();
        $fixture = routineGatewayFixture(['files' => RoutinePermission::AskFirst]);
        AgentGatewayServer::tool(SaveProjectFile::class, ['project' => $fixture['container']->public_id, 'name' => 'digest.md', 'content' => 'This week.'])->assertOk();
        $fixture['run']->update(['status' => AgentRunStatus::Succeeded]);
        $fixture['routine']->update(['container_id' => $fixture['otherInvited']->id]);

        $decided = app(ApproveAgentAction::class)->handle($fixture['owner'], AiApproval::query()->where('run_id', $fixture['run']->id)->sole());

        expect($decided->status)->toBe(AgentApprovalStatus::Failed);
        expect(ProjectFile::query()->exists())->toBeFalse();
    });

    it('needs a scope for Files, like the actions on tasks', function (): void {
        $routine = AiRoutine::factory()->allowing(['files' => RoutinePermission::DoIt])->make(['container_id' => null]);

        expect($routine->toolModes()[GatewayTool::SaveProjectFile->value])->toBe(RoutinePermission::Off->value);
    });
});

describe('request_greptile_review in a routine\'s run', function (): void {
    it('asks Greptile about a task in the scope when Comment is Do it', function (): void {
        $fixture = routineGatewayFixture(['comment' => RoutinePermission::DoIt]);
        StackGreptileSetting::factory()->withKey()->create(['stack_id' => $fixture['stack']->id]);
        $pullRequest = TaskPullRequest::factory()->create([
            'task_id' => $fixture['task']->id, 'owner' => 'acme', 'repo' => 'web', 'number' => 12, 'url' => 'https://github.com/acme/web/pull/12',
        ]);
        Http::preventStrayRequests();
        fakeGreptileReviewRequest();

        expect($fixture['tools'])->toContain(GatewayTool::RequestGreptileReview->value);
        AgentGatewayServer::tool(RequestGreptileReview::class, ['task' => $fixture['task']->public_id])
            ->assertOk()
            ->assertStructuredContentPath('public_id', $pullRequest->public_id);
    });

    it('is not given the tool unless Comment is Do it, whatever else is', function (RoutinePermission $comment): void {
        $fixture = routineGatewayFixture([
            'comment' => $comment,
            ...array_fill_keys(['tasks', 'statuses', 'chat', 'email', 'files'], RoutinePermission::DoIt),
        ]);

        expect($fixture['tools'])->not->toContain(GatewayTool::RequestGreptileReview->value);
    })->with([RoutinePermission::Off, RoutinePermission::AskFirst]);

    it('leaves routines without any tool that neither reads nor has a permission', function (): void {
        $modes = AiRoutine::factory()->make()->toolModes();
        $grantedWithoutReading = array_filter(GatewayTool::cases(), fn (GatewayTool $tool): bool => $modes[$tool->value] !== RoutinePermission::Off->value && ! $tool->isForPlanning());

        expect(GatewayTool::values($grantedWithoutReading))->toBe([]);
    });

    it('refuses once Comment is turned down while the run is going', function (): void {
        $fixture = routineGatewayFixture(['comment' => RoutinePermission::DoIt]);
        Http::fake();
        $fixture['routine']->update(['permissions' => [...$fixture['routine']->permissions, 'comment' => RoutinePermission::AskFirst->value]]);
        app(RegrantRoutineRuns::class)->handle($fixture['routine']);
        actForRoutineRun($fixture);

        AgentGatewayServer::tool(RequestGreptileReview::class, ['task' => $fixture['task']->public_id])->assertHasErrors();

        Http::assertNothingSent();
    });
});
