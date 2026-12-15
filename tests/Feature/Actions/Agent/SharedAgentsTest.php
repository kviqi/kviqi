<?php

use App\Actions\Agent\CreateAgent;
use App\Actions\Agent\Data\CreateAgentData;
use App\Actions\Agent\Data\UpdateAgentData;
use App\Actions\Agent\GetAgent;
use App\Actions\Agent\ListAgents;
use App\Actions\Agent\ListUsableAgents;
use App\Actions\Agent\UpdateAgent;
use App\Actions\AgentRuntime\CreateInstallToken;
use App\Actions\AgentRuntime\Data\CreateInstallTokenData;
use App\Actions\AgentRuntime\Data\PollPairingData;
use App\Actions\AgentRuntime\ListOwnRuntimes;
use App\Actions\AgentRuntime\ListRuntimes;
use App\Actions\AgentRuntime\PollPairing;
use App\Actions\Task\Data\SyncTaskAssigneesData;
use App\Actions\Task\SyncTaskAssignees;
use App\Models\AiAgent;
use App\Models\AiRuntime;
use App\Models\Stack;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * A stack with an admin, a member, the admin's shared machine and a shared agent on it.
 *
 * @return array{stack: Stack, admin: User, member: User, machine: AiRuntime, agent: AiAgent}
 */
function sharedAgentFixture(): array
{
    $stack = Stack::factory()->create();
    $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
    $member = User::factory()->create(['stack_id' => $stack->id]);
    $machine = AiRuntime::factory()->ownedBy($admin)->shared()->create(['name' => 'Coder']);
    $agent = AiAgent::factory()->ownedBy($admin, $machine)->create(['name' => 'Reviewer', 'owner_user_id' => null]);

    return compact('stack', 'admin', 'member', 'machine', 'agent');
}

/**
 * @return array<string, mixed>
 */
function agentFormFor(AiAgent $agent, AiRuntime $machine): array
{
    return ['name' => $agent->name, 'kind' => 'coding', 'active' => true, 'runtime_public_id' => $machine->public_id, 'tool' => 'pretend'];
}

describe('shared machines', function (): void {
    it('pairs a shared machine from a stack admin\'s shared install token', function (): void {
        $admin = User::factory()->stackAdmin()->create();
        $install = app(CreateInstallToken::class)->handle($admin, new CreateInstallTokenData(shared: true));

        $status = app(PollPairing::class)->handle(PollPairingData::from(['device_code' => $install->token, 'name' => 'coder-kviqi']));

        $machine = AiRuntime::where('public_id', $status->runtime_public_id)->sole();
        expect($machine->is_shared)->toBeTrue()
            ->and($machine->owner_user_id)->toBe($admin->id)
            ->and($machine->stack_id)->toBe($admin->stack_id);
    });

    it('pairs a personal machine from an ordinary install token', function (): void {
        $install = app(CreateInstallToken::class)->handle(User::factory()->create());

        $status = app(PollPairing::class)->handle(PollPairingData::from(['device_code' => $install->token, 'name' => 'Laptop']));

        expect(AiRuntime::where('public_id', $status->runtime_public_id)->sole()->is_shared)->toBeFalse();
    });

    it('lets only stack admins make shared machines', function (): void {
        expect(Gate::forUser(User::factory()->stackAdmin()->create())->allows('share-runtimes'))->toBeTrue()
            ->and(Gate::forUser(User::factory()->create())->allows('share-runtimes'))->toBeFalse();
    });

    it('shows a member their own machines and the stack\'s shared ones, which only admins revoke', function (): void {
        ['stack' => $stack, 'admin' => $admin, 'member' => $member, 'machine' => $shared] = sharedAgentFixture();
        $own = AiRuntime::factory()->ownedBy($member)->create();
        AiRuntime::factory()->ownedBy(User::factory()->create(['stack_id' => $stack->id]))->create();
        AiRuntime::factory()->shared()->create();

        $listed = app(ListRuntimes::class)->handle($member);

        expect($listed->pluck('public_id')->sort()->values()->all())->toBe(collect([$own->public_id, $shared->public_id])->sort()->values()->all())
            ->and($listed->firstWhere('public_id', $shared->public_id)->can_revoke)->toBeFalse()
            ->and(app(ListRuntimes::class)->handle($admin)->firstWhere('public_id', $shared->public_id)->can_revoke)->toBeTrue();
    });

    it('stops whoever paired a shared machine revoking it once they are no longer an admin', function (): void {
        ['admin' => $pairedBy, 'machine' => $shared] = sharedAgentFixture();
        $laptop = AiRuntime::factory()->ownedBy($pairedBy)->create();
        $pairedBy->update(['stack_role' => 'member']);

        expect(Gate::forUser($pairedBy->refresh())->allows('delete', $shared))->toBeFalse()
            ->and(Gate::forUser($pairedBy)->allows('delete', $laptop))->toBeTrue();
    });

    it('offers shared machines for new agents to stack admins only', function (): void {
        ['admin' => $admin, 'member' => $member, 'machine' => $shared] = sharedAgentFixture();

        expect(app(ListOwnRuntimes::class)->handle($admin)->pluck('public_id'))->toContain($shared->public_id)
            ->and(app(ListOwnRuntimes::class)->handle($member)->pluck('public_id'))->not->toContain($shared->public_id);
    });
});

describe('shared agents', function (): void {
    it('shares an agent a stack admin puts on a shared machine, so it has no owner', function (): void {
        ['admin' => $admin, 'machine' => $shared] = sharedAgentFixture();

        $agent = app(CreateAgent::class)->handle($admin, CreateAgentData::from([
            'name' => 'Builder', 'kind' => 'coding', 'runtime_public_id' => $shared->public_id, 'tool' => 'pretend',
        ]));

        expect($agent->is_shared)->toBeTrue()
            ->and($agent->is_own)->toBeFalse()
            ->and(AiAgent::where('public_id', $agent->public_id)->sole()->owner_user_id)->toBeNull();
    });

    it('shares a stack admin\'s own agent when they move it onto a shared machine', function (): void {
        ['admin' => $admin, 'machine' => $shared] = sharedAgentFixture();
        $agent = AiAgent::factory()->ownedBy($admin)->create();

        app(UpdateAgent::class)->handle($admin, $agent, UpdateAgentData::from(agentFormFor($agent, $shared)));

        expect($agent->refresh()->owner_user_id)->toBeNull()
            ->and($agent->isShared())->toBeTrue();
    });

    it('refuses a member putting an agent on a shared machine', function (): void {
        ['member' => $member, 'machine' => $shared] = sharedAgentFixture();

        expectValidationError(fn () => app(CreateAgent::class)->handle($member, CreateAgentData::from([
            'name' => 'Builder', 'kind' => 'coding', 'runtime_public_id' => $shared->public_id, 'tool' => 'pretend',
        ])), 'runtime_public_id');
    });

    it('keeps Antigravity off shared machines, which share one person\'s plan', function (): void {
        ['admin' => $admin, 'machine' => $shared] = sharedAgentFixture();
        $shared->update(['capabilities' => ['tools' => [['id' => 'antigravity', 'version' => '1.5.27']]]]);

        expect(app(ListRuntimes::class)->handle($admin)->firstWhere('public_id', $shared->public_id)->unavailable_tools)->toBe(['antigravity']);
        expectValidationError(fn () => app(CreateAgent::class)->handle($admin, CreateAgentData::from([
            'name' => 'Builder', 'kind' => 'coding', 'runtime_public_id' => $shared->public_id, 'tool' => 'antigravity',
        ])), 'tool');
    });

    it('runs an agent with Antigravity on its owner\'s own machine', function (): void {
        ['member' => $member] = sharedAgentFixture();
        $own = AiRuntime::factory()->ownedBy($member)->create([
            'capabilities' => ['tools' => [['id' => 'antigravity', 'version' => '1.5.27']]],
        ]);

        $agent = app(CreateAgent::class)->handle($member, CreateAgentData::from([
            'name' => 'Aggie', 'kind' => 'coding', 'runtime_public_id' => $own->public_id, 'tool' => 'antigravity',
        ]));

        expect($agent->is_own)->toBeTrue()
            ->and($agent->is_shared)->toBeFalse()
            ->and(app(ListRuntimes::class)->handle($member)->firstWhere('public_id', $own->public_id)->unavailable_tools)->toBe([]);
    });

    it('lets everyone in the stack see and start a shared agent, but only admins change it', function (): void {
        ['admin' => $admin, 'member' => $member, 'agent' => $agent] = sharedAgentFixture();

        $forMember = app(GetAgent::class)->handle($member, $agent);

        expect(app(ListUsableAgents::class)->handle($member)->pluck('public_id')->all())->toBe([$agent->public_id])
            ->and(app(ListAgents::class)->handle($member)->pluck('public_id')->all())->toBe([$agent->public_id])
            ->and($forMember->is_shared)->toBeTrue()
            ->and($forMember->is_usable)->toBeTrue()
            ->and($forMember->can_edit)->toBeFalse()
            ->and($forMember->can_delete)->toBeFalse()
            ->and(app(GetAgent::class)->handle($admin, $agent)->can_edit)->toBeTrue();
    });

    it('keeps a shared agent out of other stacks', function (): void {
        ['agent' => $agent] = sharedAgentFixture();
        $outsider = User::factory()->create();

        expect(AiAgent::query()->withoutGlobalScope('stack')->usableBy($outsider)->exists())->toBeFalse()
            ->and(AiAgent::query()->withoutGlobalScope('stack')->viewableBy($outsider)->exists())->toBeFalse()
            ->and($agent->isViewableBy($outsider))->toBeFalse()
            ->and($agent->isUsableBy($outsider))->toBeFalse();
    });

    it('starts a shared agent a member assigns, as that member', function (): void {
        $fixture = agentTaskFixture(fn (array $fixture): User => User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]));
        $fixture['agent']->runtime->update(['is_shared' => true]);
        $fixture['agent']->update(['owner_user_id' => null]);

        app(SyncTaskAssignees::class)->handle($fixture['task'], SyncTaskAssigneesData::from([
            'container_public_id' => $fixture['container']->public_id,
            'assignee_emails' => [$fixture['agent']->user->email],
        ]), $fixture['user']);

        $run = agentRuns($fixture)->sole();
        expect($run->requested_by)->toBe($fixture['user']->id)
            ->and($run->agent_snapshot['shared'])->toBeTrue();
    });

    it('moves a shared agent only to another shared machine', function (): void {
        ['admin' => $admin, 'agent' => $agent] = sharedAgentFixture();
        $laptop = AiRuntime::factory()->ownedBy($admin)->create();
        $otherShared = AiRuntime::factory()->ownedBy($admin)->shared()->create();

        expectValidationError(
            fn () => app(UpdateAgent::class)->handle($admin, $agent, UpdateAgentData::from(agentFormFor($agent, $laptop))),
            'runtime_public_id',
        );

        app(UpdateAgent::class)->handle($admin, $agent, UpdateAgentData::from(agentFormFor($agent, $otherShared)));
        expect($agent->refresh()->runtime_id)->toBe($otherShared->id);
    });
});
