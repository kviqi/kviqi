<?php

use App\Actions\Agent\Data\UpdateAgentData;
use App\Actions\Agent\UpdateAgent;
use App\Enums\AgentKind;
use App\Events\StackWorkspaceChanged;
use App\Models\AiAgent;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

describe('UpdateAgent action', function (): void {
    it('updates the agent and renames its user', function (): void {
        $owner = User::factory()->create();
        $agent = AiAgent::factory()->ownedBy($owner)->create(['tools' => ['read_task']]);

        $result = app(UpdateAgent::class)->handle($owner, $agent, UpdateAgentData::from([
            'name' => 'Renamed '.uniqid(),
            'kind' => 'general',
            'active' => false,
            'runtime_public_id' => $agent->runtime->public_id,
            'tool' => 'pretend',
            'instructions' => 'New instructions',
            'tools' => ['add_task_comment'],
            'model' => 'claude-sonnet-5-5',
        ]));

        expect($result->kind)->toBe(AgentKind::General);
        expect($result->active)->toBeFalse();
        expect($result->instructions)->toBe('New instructions');
        expect($result->tools)->toBe(['add_task_comment']);
        expect($result->model)->toBe('claude-sonnet-5-5');
        expect($agent->user->fresh()->name)->toBe($result->name);
    });

    it('keeps the tools when none are sent', function (): void {
        $owner = User::factory()->create();
        $agent = AiAgent::factory()->ownedBy($owner)->create(['tools' => ['read_task']]);

        $result = app(UpdateAgent::class)->handle($owner, $agent, UpdateAgentData::from([
            'name' => $agent->name,
            'kind' => 'coding',
            'active' => true,
            'runtime_public_id' => $agent->runtime->public_id,
            'tool' => 'pretend',
        ]));

        expect($result->tools)->toBe(['read_task']);
    });

    it('sets the picture when sent, clears it with null, and keeps it when left out', function (): void {
        $owner = User::factory()->create();
        $agent = AiAgent::factory()->ownedBy($owner)->create();
        $update = fn (array $input) => app(UpdateAgent::class)->handle($owner, $agent, UpdateAgentData::from([
            'name' => $agent->name,
            'kind' => 'coding',
            'active' => true,
            'runtime_public_id' => $agent->runtime->public_id,
            'tool' => 'pretend',
            ...$input,
        ]));

        expect($update(['avatar_emoji' => '🦉'])->avatar_emoji)->toBe('🦉');
        expect($update([])->avatar_emoji)->toBe('🦉');
        expect($update(['avatar_emoji' => null])->avatar_emoji)->toBeNull();
        expect($agent->user->fresh()->avatar_emoji)->toBeNull();
    });

    it('tells the stack the agent\'s identity changed only when its name or picture did', function (array $input, string $subject): void {
        $owner = User::factory()->create();
        $agent = AiAgent::factory()->ownedBy($owner)->create();
        $agent->user->forceFill(['name' => $agent->name])->save();
        Event::fake([StackWorkspaceChanged::class]);

        app(UpdateAgent::class)->handle($owner, $agent, UpdateAgentData::from([
            'name' => $agent->name,
            'kind' => 'coding',
            'active' => false,
            'runtime_public_id' => $agent->runtime->public_id,
            'tool' => 'pretend',
            ...$input,
        ]));

        Event::assertDispatched(
            StackWorkspaceChanged::class,
            fn (StackWorkspaceChanged $event): bool => $event->broadcastWith() === ['subject' => $subject, 'public_id' => $agent->public_id],
        );
        Event::assertDispatchedTimes(StackWorkspaceChanged::class, 1);
    })->with([
        'a new name' => [['name' => 'Renamed '.uniqid()], 'agent_identity'],
        'a new picture' => [['avatar_emoji' => '🦉'], 'agent_identity'],
        'neither' => [[], 'agent'],
    ]);

    it('rejects a name used by another agent in the stack', function (): void {
        $owner = User::factory()->create();
        $agent = AiAgent::factory()->ownedBy($owner)->create();
        $other = AiAgent::factory()->create(['stack_id' => $agent->stack_id]);

        expect(fn () => app(UpdateAgent::class)->handle($owner, $agent, UpdateAgentData::from([
            'name' => $other->name,
            'kind' => 'coding',
            'active' => true,
            'runtime_public_id' => $agent->runtime->public_id,
            'tool' => 'pretend',
        ])))->toThrow(ValidationException::class);
    });
});
