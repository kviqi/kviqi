<?php

use App\Actions\AgentApproval\ApproveAgentAction;
use App\Actions\AgentApproval\DenyAgentAction;
use App\Actions\AgentApproval\Helpers\BuildAgentApprovalData;
use App\Actions\AgentGateway\Helpers\RunGatewayContext;
use App\Actions\AgentGateway\IssueRunToken;
use App\Actions\Routine\GetRoutine as GetRoutineAction;
use App\Actions\Routine\Helpers\BuildRoutineData;
use App\Actions\Routine\Helpers\EnsureRoutineLimits;
use App\Enums\AgentApprovalKind;
use App\Enums\AgentApprovalStatus;
use App\Enums\AgentKind;
use App\Enums\AgentRunStatus;
use App\Enums\ContainerVisibility;
use App\Enums\GatewayTool;
use App\Enums\RoutineChangeKind;
use App\Enums\RoutineChangeProposal;
use App\Enums\RoutinePermission;
use App\Enums\RoutineStatus;
use App\Mcp\Servers\AgentGatewayServer;
use App\Mcp\Tools\GetRoutine;
use App\Mcp\Tools\ListRoutines;
use App\Mcp\Tools\ProposeRoutine;
use App\Mcp\Tools\ProposeRoutineChange;
use App\Models\AiAgent;
use App\Models\AiApproval;
use App\Models\AiRoutine;
use App\Models\AiRoutineChange;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRunToken;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\User;

/**
 * A member chatting with their own general agent Rune, in a stack with a project they can see.
 * The run answers in their conversation (or a chat with their colleague Ola), its token issued as a runtime's claim issues it, and
 * this request acts for it.
 *
 * @param  array<string, mixed>  $runAttributes
 * @return array<string, mixed>
 */
function proposalFixture(array $runAttributes = [], AgentKind $kind = AgentKind::General, bool $inGroupChat = false): array
{
    $fixture = taskFixture();
    $fixture['container']->update(['visibility' => ContainerVisibility::Stack]);
    $fixture['member'] = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Mia']);
    $fixture['agent'] = AiAgent::factory()->ownedBy($fixture['member'])->create(['kind' => $kind, 'name' => 'Rune']);
    $fixture['inbox'] = Conversation::factory()->between($fixture['member'], $fixture['agent']->user)->create();
    $fixture['colleague'] = User::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Ola']);
    $fixture['chat'] = Conversation::factory()->chat($fixture['member'], $fixture['colleague'], $fixture['agent']->user)->create();
    $fixture['run'] = AiRun::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'agent_id' => $fixture['agent']->id,
        'requested_by' => $fixture['member']->id,
        'runtime_id' => $fixture['agent']->runtime_id,
        'conversation_id' => $inGroupChat ? $fixture['chat']->id : $fixture['inbox']->id,
        'status' => AgentRunStatus::Running,
        'agent_snapshot' => ['name' => 'Rune', 'kind' => $kind->value],
        ...$runAttributes,
    ]);
    $attempt = AiRunAttempt::factory()->forRun($fixture['run'])->create();
    $fixture['tools'] = app(IssueRunToken::class)->handle($attempt, $fixture['run'])->tools;

    $token = AiRunToken::query()->where('attempt_id', $attempt->id)->sole()->fresh(['attempt.run.agent.user', 'attempt.run.requester']);
    app(RunGatewayContext::class)->actFor($token);
    test()->actingAs($token->attempt->run->agent->user);

    return $fixture;
}

/**
 * @param  array<string, mixed>  $fixture
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function proposedRoutineArguments(array $fixture, array $overrides = []): array
{
    return [
        'name' => 'Launch status',
        'instructions' => 'Write the launch status.',
        'schedule' => ['frequency' => 'weekly', 'days' => [5], 'time' => '08:00', 'timezone' => 'Europe/Copenhagen'],
        'scope' => $fixture['container']->public_id,
        'permissions' => ['comment' => 'do_it'],
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $fixture
 */
function proposalApproval(array $fixture): AiApproval
{
    return AiApproval::query()->where('run_id', $fixture['run']->id)->sole();
}

describe('the routine tools a run gets', function (): void {
    it('are granted to a general agent\'s ordinary run', function (): void {
        $fixture = proposalFixture();

        expect($fixture['tools'])->toContain(
            GatewayTool::ListRoutineTemplates->value,
            GatewayTool::ListRoutines->value,
            GatewayTool::GetRoutine->value,
            GatewayTool::ProposeRoutine->value,
            GatewayTool::ProposeRoutineChange->value,
        );
    });

    it('are never granted to another kind of agent', function (): void {
        $fixture = proposalFixture(kind: AgentKind::Coding);

        expect(array_filter($fixture['tools'], fn (string $tool): bool => GatewayTool::from($tool)->isRoutineTool()))->toBe([]);
    });

    it('are never granted to a routine\'s run', function (): void {
        $routine = AiRoutine::factory()->allowing(['comment' => RoutinePermission::DoIt])->create();

        expect(array_filter(array_keys(array_filter($routine->toolModes(), fn (string $mode): bool => $mode !== 'off')), fn (string $tool): bool => GatewayTool::from($tool)->isRoutineTool()))->toBe([]);
    });

    it('never do it straight away, whatever a grant says', function (): void {
        $run = AiRun::factory()->make(['tool_modes' => [GatewayTool::ProposeRoutine->value => 'do_it']]);

        expect($run->toolMode(GatewayTool::ProposeRoutine))->toBe(RoutinePermission::AskFirst);
        expect((new AiRun)->toolMode(GatewayTool::ProposeRoutineChange))->toBe(RoutinePermission::AskFirst);
    });
});

describe('reading the person\'s routines', function (): void {
    it('lists and gets only the requester\'s routines', function (): void {
        $fixture = proposalFixture();
        $theirs = AiRoutine::factory()->forAgent($fixture['agent'])->create(['name' => 'Mine']);
        $someoneElses = AiRoutine::factory()->forAgent(AiAgent::factory()->ownedBy(User::factory()->create(['stack_id' => $fixture['stack']->id]))->create(['kind' => AgentKind::General]))->create();

        AgentGatewayServer::tool(ListRoutines::class, [])
            ->assertOk()
            ->assertStructuredContentPath('routines.*.public_id', [$theirs->public_id]);
        AgentGatewayServer::tool(GetRoutine::class, ['routine' => $theirs->public_id])
            ->assertOk()
            ->assertStructuredContentPath('routine.name', 'Mine');
        AgentGatewayServer::tool(GetRoutine::class, ['routine' => $someoneElses->public_id])
            ->assertHasErrors(['of the person you work for exists']);
    });
});

describe('propose_routine', function (): void {
    it('proposes a routine for the requester, done by the run\'s own agent', function (): void {
        $fixture = proposalFixture();

        AgentGatewayServer::tool(ProposeRoutine::class, proposedRoutineArguments($fixture))
            ->assertOk()
            ->assertStructuredContentPath('status', 'pending')
            ->assertStructuredContentPath('result', 'Proposed a routine: Launch status, Fridays at 08:00');

        $approval = proposalApproval($fixture);
        expect($approval->kind)->toBe(AgentApprovalKind::CreateRoutine);
        expect($approval->requested_by)->toBe($fixture['member']->id);
        expect($approval->action['routine']['agent_public_id'])->toBe($fixture['agent']->public_id);
        expect(AiRoutine::query()->where('owner_user_id', $fixture['member']->id)->exists())->toBeFalse();

        $card = app(ApproveAgentAction::class)->handle($fixture['member'], $approval);

        expect($card->status)->toBe(AgentApprovalStatus::Approved);
        expect($card->routine->name)->toBe('Launch status');
        expect($card->routine->agent_name)->toBe('Rune');
        expect($card->routine->scope_name)->toBe($fixture['container']->name);
        expect($card->routine->permissions->comment)->toBe(RoutinePermission::DoIt);
        expect($card->routine->delivery_description)->toBe('Your inbox');

        $routine = AiRoutine::query()->where('owner_user_id', $fixture['member']->id)->sole();
        expect($routine->agent_id)->toBe($fixture['agent']->id);
        expect($routine->created_by_run_id)->toBe($fixture['run']->id);
        expect(AiRoutineChange::query()->where('routine_id', $routine->id)->sole()->run_id)->toBe($fixture['run']->id);

        $createdBy = app(BuildRoutineData::class)->one($routine, $fixture['member'])->created_by;
        expect($createdBy->agent_name)->toBe('Rune');
        expect($createdBy->conversation_public_id)->toBe($fixture['inbox']->public_id);
        expect(app(BuildRoutineData::class)->one($routine, $fixture['user'])->created_by)->toBeNull();
    });

    it('checks the routine as making it would', function (array $overrides, string $error): void {
        $fixture = proposalFixture();

        AgentGatewayServer::tool(ProposeRoutine::class, proposedRoutineArguments($fixture, $overrides))->assertHasErrors([$error]);

        expect(AiApproval::query()->where('run_id', $fixture['run']->id)->exists())->toBeFalse();
    })->with([
        'a scope they cannot see' => [['scope' => 'NOPE000000'], 'No project, list or sprint with that id is visible to you.'],
        'email without a mailer' => [['delivery' => ['kind' => 'email', 'addresses' => ['me@example.com']]], 'no mailer set up'],
    ]);

    it('refuses when the requester may no longer run this agent', function (): void {
        $fixture = proposalFixture();
        $fixture['agent']->update(['active' => false]);

        AgentGatewayServer::tool(ProposeRoutine::class, proposedRoutineArguments($fixture))->assertHasErrors(['Pick an active agent you may run']);
    });

    it('refuses when the requester is at their limit of routines', function (): void {
        $fixture = proposalFixture();
        AiRoutine::factory()->count(EnsureRoutineLimits::MAX_ACTIVE_PER_PERSON)->forAgent($fixture['agent'])->create();

        AgentGatewayServer::tool(ProposeRoutine::class, proposedRoutineArguments($fixture))->assertHasErrors(['active routines']);
    });

    it('fails on approval when the requester reached their limit meanwhile', function (): void {
        $fixture = proposalFixture();
        AgentGatewayServer::tool(ProposeRoutine::class, proposedRoutineArguments($fixture))->assertOk();
        AiRoutine::factory()->count(EnsureRoutineLimits::MAX_ACTIVE_PER_PERSON)->forAgent($fixture['agent'])->create();

        $card = app(ApproveAgentAction::class)->handle($fixture['member'], proposalApproval($fixture));

        expect($card->status)->toBe(AgentApprovalStatus::Failed);
        expect($card->result_message)->toContain('active routines');
        expect(AiRoutine::query()->where('owner_user_id', $fixture['member']->id)->where('name', 'Launch status')->exists())->toBeFalse();
    });

    it('makes nothing when the requester says no', function (): void {
        $fixture = proposalFixture();
        AgentGatewayServer::tool(ProposeRoutine::class, proposedRoutineArguments($fixture))->assertOk();

        app(DenyAgentAction::class)->handle($fixture['member'], proposalApproval($fixture));

        expect(AiRoutine::query()->where('owner_user_id', $fixture['member']->id)->exists())->toBeFalse();
    });
});

describe('propose_routine_change', function (): void {
    it('only reaches the requester\'s routines that use this agent', function (): void {
        $fixture = proposalFixture();
        $otherAgent = AiAgent::factory()->ownedBy($fixture['member'])->create(['kind' => AgentKind::General]);
        $usesOther = AiRoutine::factory()->forAgent($otherAgent)->create();

        AgentGatewayServer::tool(ProposeRoutineChange::class, ['routine' => $usesOther->public_id, 'change' => 'pause'])
            ->assertHasErrors(['uses you']);
    });

    it('updates only the fields it proposed, onto the routine as it is when approved', function (): void {
        $fixture = proposalFixture();
        $routine = AiRoutine::factory()->forAgent($fixture['agent'])->create(['name' => 'Status', 'container_id' => $fixture['container']->id]);

        AgentGatewayServer::tool(ProposeRoutineChange::class, [
            'routine' => $routine->public_id,
            'change' => 'update',
            'schedule' => ['frequency' => 'daily', 'time' => '09:00', 'timezone' => 'UTC'],
            'permissions' => ['statuses' => 'ask_first'],
        ])->assertOk()->assertStructuredContentPath('status', 'pending');

        $approval = proposalApproval($fixture);
        expect(array_keys($approval->action['fields']))->toEqualCanonicalizing(['schedule', 'permissions']);
        expect($approval->action['fields']['permissions'])->toBe(['statuses' => 'ask_first']);

        $routine->update(['name' => 'Renamed meanwhile', 'permissions' => [...$routine->permissions, 'comment' => 'do_it']]);
        $card = app(ApproveAgentAction::class)->handle($fixture['member'], $approval->fresh());

        expect($card->status)->toBe(AgentApprovalStatus::Approved);
        expect(array_map(fn ($change) => $change->field, $card->routine_change->changes))->toBe(['Schedule', 'May do: Statuses']);
        $routine->refresh();
        expect($routine->name)->toBe('Renamed meanwhile');
        expect($routine->schedule['frequency'])->toBe('daily');
        expect($routine->permissions['comment'])->toBe('do_it');
        expect($routine->permissions['statuses'])->toBe('ask_first');
        expect(AiRoutineChange::query()->where('routine_id', $routine->id)->sole()->run_id)->toBe($fixture['run']->id);
    });

    it('refuses an update that changes nothing', function (): void {
        $fixture = proposalFixture();
        $routine = AiRoutine::factory()->forAgent($fixture['agent'])->create(['name' => 'Status']);

        AgentGatewayServer::tool(ProposeRoutineChange::class, ['routine' => $routine->public_id, 'change' => 'update', 'name' => 'Status'])
            ->assertHasErrors(['changes nothing']);
    });

    it('pauses, resumes and deletes on approval', function (RoutineChangeProposal $change, RoutineStatus $from, ?RoutineStatus $to): void {
        $fixture = proposalFixture();
        $routine = AiRoutine::factory()->forAgent($fixture['agent'])->create(['status' => $from]);

        AgentGatewayServer::tool(ProposeRoutineChange::class, ['routine' => $routine->public_id, 'change' => $change->value])->assertOk();
        $card = app(ApproveAgentAction::class)->handle($fixture['member'], proposalApproval($fixture));

        expect($card->status)->toBe(AgentApprovalStatus::Approved);
        expect($card->routine_change->kind)->toBe($change);
        expect(AiRoutine::query()->find($routine->id)?->status)->toBe($to);
        expect(AiRoutineChange::query()->where('routine_id', $routine->id)->latest('id')->first()->change)->toBe(match ($change) {
            RoutineChangeProposal::Pause => RoutineChangeKind::Paused,
            RoutineChangeProposal::Resume => RoutineChangeKind::Resumed,
            default => RoutineChangeKind::Deleted,
        });
    })->with([
        'pause' => [RoutineChangeProposal::Pause, RoutineStatus::Active, RoutineStatus::Paused],
        'resume' => [RoutineChangeProposal::Resume, RoutineStatus::Paused, RoutineStatus::Active],
        'delete' => [RoutineChangeProposal::Delete, RoutineStatus::Active, null],
    ]);

    it('fails on approval when the routine is gone', function (): void {
        $fixture = proposalFixture();
        $routine = AiRoutine::factory()->forAgent($fixture['agent'])->create();
        AgentGatewayServer::tool(ProposeRoutineChange::class, ['routine' => $routine->public_id, 'change' => 'pause'])->assertOk();
        $routine->delete();

        $card = app(ApproveAgentAction::class)->handle($fixture['member'], proposalApproval($fixture));

        expect($card->status)->toBe(AgentApprovalStatus::Failed);
        expect($card->result_message)->toBe('The routine is gone, or no longer uses this agent.');
    });
});

describe('what others and the run may read', function (): void {
    it('shows the routine card to its requester only, and a neutral line to others in the chat', function (): void {
        $fixture = proposalFixture(inGroupChat: true);

        AgentGatewayServer::tool(ProposeRoutine::class, proposedRoutineArguments($fixture))->assertOk();

        $approval = proposalApproval($fixture);
        $forRequester = app(BuildAgentApprovalData::class)->handle($approval, $fixture['member'], null);
        $forColleague = app(BuildAgentApprovalData::class)->handle($approval, $fixture['colleague'], null);

        expect($forRequester->routine->name)->toBe('Launch status');
        expect($forRequester->private_note)->toBeNull();
        expect($forColleague->routine)->toBeNull();
        expect($forColleague->private_note)->toBe('Proposed a routine for Mia');
        expect(ConversationMessage::query()->where('conversation_id', $fixture['chat']->id)->sole()->body)->toBe('Proposed a routine for Mia');
    });

    it('tells a run that answers in a shared chat no routine\'s private parts', function (): void {
        $fixture = proposalFixture(inGroupChat: true);
        $routine = AiRoutine::factory()->forAgent($fixture['agent'])->create(['instructions' => 'Secret plan', 'container_id' => $fixture['container']->id]);
        routineAnswer($fixture, $routine, 'Secret answer');

        AgentGatewayServer::tool(GetRoutine::class, ['routine' => $routine->public_id])
            ->assertOk()
            ->assertDontSee(['Secret plan', 'Secret answer', $fixture['container']->name])
            ->assertStructuredContentPath('runs.0.answer', null);
        AgentGatewayServer::tool(ListRoutines::class, [])->assertOk()->assertDontSee(['Secret plan']);
    });

    it('tells a run that answers in the person\'s own conversation the routine\'s answers', function (): void {
        $fixture = proposalFixture();
        $routine = AiRoutine::factory()->forAgent($fixture['agent'])->create(['instructions' => 'Plan', 'container_id' => $fixture['container']->id]);
        routineAnswer($fixture, $routine, 'All on track');

        AgentGatewayServer::tool(GetRoutine::class, ['routine' => $routine->public_id])
            ->assertOk()
            ->assertStructuredContentPath('routine.instructions', 'Plan')
            ->assertStructuredContentPath('runs.0.answer', 'All on track');
    });

    it('hides a routine\'s private parts when its scope is out of the run\'s reach', function (): void {
        $fixture = proposalFixture();
        $fixture['container']->update(['visibility' => ContainerVisibility::Invited]);
        $fixture['container']->users()->attach($fixture['member']);
        $routine = AiRoutine::factory()->forAgent($fixture['agent'])->create(['instructions' => 'Secret plan', 'container_id' => $fixture['container']->id]);

        AgentGatewayServer::tool(GetRoutine::class, ['routine' => $routine->public_id])->assertOk()->assertDontSee(['Secret plan']);
    });

    it('lists the person\'s routines with whether routines and email work here', function (): void {
        proposalFixture();

        AgentGatewayServer::tool(ListRoutines::class, [])
            ->assertOk()
            ->assertStructuredContentPath('settings.enabled', true)
            ->assertStructuredContentPath('settings.email_available', false);
    });
});

describe('more proposals', function (): void {
    it('proposes a routine from a template in a time zone', function (): void {
        $fixture = proposalFixture();

        AgentGatewayServer::tool(ProposeRoutine::class, ['template' => 'weekly_project_status', 'scope' => $fixture['container']->public_id, 'timezone' => 'Europe/Copenhagen'])
            ->assertOk();

        $routine = proposalApproval($fixture)->action['routine'];
        expect($routine['name'])->toBe('Weekly project status');
        expect($routine['schedule']['timezone'])->toBe('Europe/Copenhagen');
        expect($routine['skill_names'])->toBe(['project-status-report']);
    });

    it('warns only about emailing anyone straight away, on new routines and changes alike', function (): void {
        config(['mail.default' => 'smtp']);
        $fixture = proposalFixture();
        AgentGatewayServer::tool(ProposeRoutine::class, proposedRoutineArguments($fixture, ['permissions' => ['email' => 'ask_first']]))->assertOk();
        $routine = AiRoutine::factory()->forAgent($fixture['agent'])->create();
        AgentGatewayServer::tool(ProposeRoutineChange::class, ['routine' => $routine->public_id, 'change' => 'update', 'permissions' => ['email' => 'do_it']])->assertOk();

        [$create, $change] = AiApproval::query()->where('run_id', $fixture['run']->id)->orderBy('id')->get()->all();
        $createCard = app(BuildAgentApprovalData::class)->handle($create, $fixture['member'], null);
        $changeCard = app(BuildAgentApprovalData::class)->handle($change, $fixture['member'], null);

        expect($createCard->routine->emails_anyone)->toBeFalse();
        expect($changeCard->routine_change->emails_anyone)->toBeTrue();
        expect($changeCard->routine_change->changes[0]->field)->toBe('May do: Email');
        expect($changeCard->routine_change->changes[0]->becomes_do_it)->toBeTrue();
    });

    it('fails on approval when the routine\'s agent was switched meanwhile', function (): void {
        $fixture = proposalFixture();
        $routine = AiRoutine::factory()->forAgent($fixture['agent'])->create();
        AgentGatewayServer::tool(ProposeRoutineChange::class, ['routine' => $routine->public_id, 'change' => 'pause'])->assertOk();
        $routine->update(['agent_id' => AiAgent::factory()->ownedBy($fixture['member'])->create(['kind' => AgentKind::General])->id]);

        $card = app(ApproveAgentAction::class)->handle($fixture['member'], proposalApproval($fixture));

        expect($card->status)->toBe(AgentApprovalStatus::Failed);
        expect($routine->fresh()->status)->toBe(RoutineStatus::Active);
    });

    it('shows its owner which agent run proposed each change', function (): void {
        $fixture = proposalFixture();
        $routine = AiRoutine::factory()->forAgent($fixture['agent'])->create();
        AgentGatewayServer::tool(ProposeRoutineChange::class, ['routine' => $routine->public_id, 'change' => 'pause'])->assertOk();
        app(ApproveAgentAction::class)->handle($fixture['member'], proposalApproval($fixture));

        $change = app(GetRoutineAction::class)->handle($fixture['member'], $routine->fresh())->changes[0];

        expect($change->proposed_by->agent_name)->toBe('Rune');
        expect($change->proposed_by->conversation_public_id)->toBe($fixture['inbox']->public_id);
        expect(app(GetRoutineAction::class)->handle($fixture['user'], $routine->fresh())->changes[0]->proposed_by)->toBeNull();
    });
});

/**
 * A finished run of the routine with this answer.
 *
 * @param  array<string, mixed>  $fixture
 */
function routineAnswer(array $fixture, AiRoutine $routine, string $answer): void
{
    AiRun::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'agent_id' => $fixture['agent']->id,
        'requested_by' => $fixture['member']->id,
        'routine_id' => $routine->id,
        'status' => AgentRunStatus::Succeeded,
        'summary' => $answer,
    ]);
}
