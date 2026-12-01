<?php

use App\Actions\Agent\CreateAgent;
use App\Actions\Agent\Data\CreateAgentData;
use App\Enums\AgentKind;
use App\Enums\StackRole;
use App\Enums\UserKind;
use App\Events\StackWorkspaceChanged;
use App\Models\AiAgent;
use App\Models\AiRuntime;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

describe('CreateAgent action', function (): void {
    it('creates an agent with a non-login member user and returns AgentData', function (): void {
        $admin = User::factory()->stackAdmin()->create();
        Event::fake([StackWorkspaceChanged::class]);

        $result = app(CreateAgent::class)->handle($admin, CreateAgentData::from([
            'name' => 'Frank',
            'kind' => 'coding',
            'runtime_public_id' => AiRuntime::factory()->ownedBy($admin)->create()->public_id,
            'tool' => 'pretend',
            'instructions' => 'Keep it short.',
            'tools' => ['add_task_comment'],
            'model' => 'claude-opus-5-5',
        ]));

        $agent = AiAgent::where('public_id', $result->public_id)->firstOrFail();
        expect($result->name)->toBe('Frank');
        expect($result->kind)->toBe(AgentKind::Coding);
        expect($result->instructions)->toBe('Keep it short.');
        expect($result->tools)->toBe(['add_task_comment']);
        expect($result->model)->toBe('claude-opus-5-5');
        expect($result->active)->toBeTrue();
        expect($agent->stack_id)->toBe($admin->stack_id);
        expect($agent->owner_user_id)->toBe($admin->id);
        expect($agent->tool)->toBe('pretend');
        expect($result->is_own)->toBeTrue();

        $user = $agent->user;
        expect($user->kind)->toBe(UserKind::Agent);
        expect($user->stack_id)->toBe($admin->stack_id);
        expect($user->stack_role)->toBe(StackRole::Member);
        expect($user->is_admin)->toBeFalse();
        expect($user->name)->toBe('Frank');
        expect($user->email)->toEndWith('@agents.invalid');

        Event::assertDispatched(
            StackWorkspaceChanged::class,
            fn (StackWorkspaceChanged $event): bool => $event->broadcastWith() === ['subject' => 'agent', 'public_id' => $result->public_id],
        );
    });

    it('gives the agent\'s user the picked emoji, or none', function (): void {
        $owner = User::factory()->create();
        $machine = ['kind' => 'coding', 'runtime_public_id' => AiRuntime::factory()->ownedBy($owner)->create()->public_id, 'tool' => 'pretend'];

        $withPicture = app(CreateAgent::class)->handle($owner, CreateAgentData::from(['name' => 'Scout', 'avatar_emoji' => '🔭', ...$machine]));
        $withoutPicture = app(CreateAgent::class)->handle($owner, CreateAgentData::from(['name' => 'Plain', ...$machine]));

        expect($withPicture->avatar_emoji)->toBe('🔭');
        expect(AiAgent::where('public_id', $withPicture->public_id)->sole()->user->avatar_emoji)->toBe('🔭');
        expect($withoutPicture->avatar_emoji)->toBeNull();
    });

    it('rejects a name already used in the same stack', function (): void {
        $admin = User::factory()->stackAdmin()->create();
        $existing = AiAgent::factory()->create(['stack_id' => $admin->stack_id]);

        expect(fn () => app(CreateAgent::class)->handle($admin, CreateAgentData::from([
            'name' => $existing->name,
            'kind' => 'coding',
            'runtime_public_id' => AiRuntime::factory()->ownedBy($admin)->create()->public_id,
            'tool' => 'pretend',
        ])))->toThrow(ValidationException::class);
    });

    it('allows the same name in another stack and after the old agent is deleted', function (): void {
        $admin = User::factory()->stackAdmin()->create();
        $inOtherStack = AiAgent::factory()->create();
        $deleted = AiAgent::factory()->create(['stack_id' => $admin->stack_id]);
        $deleted->delete();
        $action = app(CreateAgent::class);
        $runtime = AiRuntime::factory()->ownedBy($admin)->create();
        $machine = ['runtime_public_id' => $runtime->public_id, 'tool' => 'pretend'];

        $sameAsOtherStack = $action->handle($admin, CreateAgentData::from(['name' => $inOtherStack->name, 'kind' => 'coding', ...$machine]));
        $sameAsDeleted = $action->handle($admin, CreateAgentData::from(['name' => $deleted->name, 'kind' => 'general', ...$machine]));

        expect($sameAsOtherStack->name)->toBe($inOtherStack->name);
        expect($sameAsDeleted->name)->toBe($deleted->name);
    });

    it('rejects an invalid kind and duplicate tools', function (array $input, string $errorKey): void {
        try {
            CreateAgentData::validate(['name' => 'Frank', 'kind' => 'coding', 'runtime_public_id' => 'abc', 'tool' => 'pretend', ...$input]);
        } catch (ValidationException $exception) {
            expect($exception->errors())->toHaveKey($errorKey);

            return;
        }

        $this->fail('Expected a ValidationException.');
    })->with([
        'unknown kind' => [['kind' => 'wizard'], 'kind'],
        'duplicate tools' => [['tools' => ['a', 'a']], 'tools.0'],
        'a picture that is not an emoji' => [['avatar_emoji' => 'F'], 'avatar_emoji'],
    ]);

    it('rejects a machine that is not yours, a revoked machine, and a tool it does not have', function (): void {
        $user = User::factory()->create();
        $someoneElses = AiRuntime::factory()->create(['stack_id' => $user->stack_id]);
        $revoked = AiRuntime::factory()->ownedBy($user)->create(['revoked_at' => now()]);
        $mine = AiRuntime::factory()->ownedBy($user)->create();

        foreach ([
            [$someoneElses, 'pretend', 'runtime_public_id'],
            [$revoked, 'pretend', 'runtime_public_id'],
            [$mine, 'claude', 'tool'],
        ] as [$runtime, $tool, $errorKey]) {
            expectValidationError(
                fn () => app(CreateAgent::class)->handle($user, CreateAgentData::from([
                    'name' => 'Frank '.uniqid(),
                    'kind' => 'coding',
                    'runtime_public_id' => $runtime->public_id,
                    'tool' => $tool,
                ])),
                $errorKey,
            );
        }
    });

    it('lets anyone create agents, only the owner edit them, and an admin also remove them', function (): void {
        $owner = User::factory()->create();
        $other = User::factory()->create(['stack_id' => $owner->stack_id]);
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $owner->stack_id]);
        $agent = AiAgent::factory()->ownedBy($owner)->create();

        expect(Gate::forUser($other)->allows('create', AiAgent::class))->toBeTrue();
        expect(Gate::forUser($owner)->allows('update', $agent))->toBeTrue();
        expect(Gate::forUser($other)->allows('update', $agent))->toBeFalse();
        expect(Gate::forUser($admin)->allows('update', $agent))->toBeFalse();
        expect(Gate::forUser($other)->allows('delete', $agent))->toBeFalse();
        expect(Gate::forUser($admin)->allows('delete', $agent))->toBeTrue();
    });
});
