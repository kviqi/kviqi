<?php

use App\Enums\AgentKind;
use App\Enums\RoutineStatus;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\CreateRoutine;
use App\Mcp\Tools\Personal\DeleteRoutine;
use App\Mcp\Tools\Personal\GetRoutine;
use App\Mcp\Tools\Personal\ListRoutineRuns;
use App\Mcp\Tools\Personal\ListRoutines;
use App\Mcp\Tools\Personal\PauseRoutine;
use App\Mcp\Tools\Personal\RunRoutineNow;
use App\Mcp\Tools\Personal\SetRoutinesEnabled;
use App\Mcp\Tools\Personal\UpdateRoutine;
use App\Models\AiAgent;
use App\Models\AiRoutine;
use App\Models\User;

/**
 * A member of a stack with their own general agent, and a project they can see.
 *
 * @return array<string, mixed>
 */
function personalRoutineFixture(): array
{
    $fixture = taskFixture();
    $fixture['member'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['container']->users()->attach($fixture['member']);
    $fixture['agent'] = AiAgent::factory()->ownedBy($fixture['member'])->create(['kind' => AgentKind::General]);

    return $fixture;
}

describe('routines through the personal MCP', function (): void {
    it('makes, lists, changes, runs, pauses and deletes a routine', function (): void {
        $fixture = personalRoutineFixture();
        $server = PersonalServer::actingAs($fixture['member']);

        $server->tool(CreateRoutine::class, [
            'agent' => $fixture['agent']->public_id,
            'name' => 'Launch status',
            'instructions' => 'Write the status of the launch project.',
            'schedule' => ['frequency' => 'weekly', 'days' => [5], 'time' => '08:00', 'timezone' => 'Europe/Copenhagen'],
            'scope' => $fixture['container']->public_id,
            'permissions' => ['comment' => 'ask_first'],
        ])
            ->assertOk()
            ->assertStructuredContentPath('schedule_description', 'Fridays at 08:00')
            ->assertStructuredContentPath('permissions.comment', 'ask_first')
            ->assertStructuredContentPath('delivery.kind', 'inbox');

        $routine = AiRoutine::query()->where('owner_user_id', $fixture['member']->id)->sole();

        $server->tool(ListRoutines::class, [])
            ->assertOk()
            ->assertStructuredContentPath('routines.*.public_id', [$routine->public_id])
            ->assertStructuredContentPath('settings.enabled', true);

        $server->tool(UpdateRoutine::class, ['routine' => $routine->public_id, 'permissions' => ['statuses' => 'do_it']])
            ->assertOk()
            ->assertStructuredContentPath('permissions.comment', 'ask_first')
            ->assertStructuredContentPath('permissions.statuses', 'do_it')
            ->assertStructuredContentPath('name', 'Launch status');

        $server->tool(RunRoutineNow::class, ['routine' => $routine->public_id])
            ->assertOk()
            ->assertStructuredContentPath('kind', 'run');
        expect(routineRuns($routine)->count())->toBe(1);

        $server->tool(GetRoutine::class, ['routine' => $routine->public_id])
            ->assertOk()
            ->assertStructuredContentPath('routine.public_id', $routine->public_id);

        $server->tool(ListRoutineRuns::class, ['routine' => $routine->public_id])
            ->assertOk()
            ->assertStructuredContentPath('runs.0.kind', 'run');

        $server->tool(PauseRoutine::class, ['routine' => $routine->public_id])
            ->assertOk()
            ->assertStructuredContentPath('status', 'paused');

        $server->tool(DeleteRoutine::class, ['routine' => $routine->public_id])->assertOk();
        expect(AiRoutine::query()->find($routine->id))->toBeNull();
    });

    it('says in plain words what is wrong with a routine', function (): void {
        $fixture = personalRoutineFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(CreateRoutine::class, [
                'agent' => $fixture['agent']->public_id,
                'name' => 'Too often',
                'instructions' => 'Check things.',
                'schedule' => ['frequency' => 'weekly', 'time' => '08:00', 'timezone' => 'UTC'],
            ])
            ->assertHasErrors(['A weekly routine needs at least one day: 1 is Monday and 7 is Sunday.']);
    });

    it('keeps another member\'s routine out of reach', function (): void {
        $fixture = personalRoutineFixture();
        $theirs = AiRoutine::factory()->forAgent(AiAgent::factory()->ownedBy(User::factory()->create(['stack_id' => $fixture['stack']->id]))->create(['kind' => AgentKind::General]))->create();

        PersonalServer::actingAs($fixture['member'])
            ->tool(PauseRoutine::class, ['routine' => $theirs->public_id])
            ->assertHasErrors();

        expect($theirs->fresh()->status)->toBe(RoutineStatus::Active);
    });

    it('lets only a stack admin turn routines off for the stack', function (): void {
        $fixture = personalRoutineFixture();

        PersonalServer::actingAs($fixture['member'])
            ->tool(SetRoutinesEnabled::class, ['enabled' => false])
            ->assertHasErrors();
        expect($fixture['stack']->fresh()->routines_enabled)->toBeTrue();

        PersonalServer::actingAs($fixture['user'])
            ->tool(SetRoutinesEnabled::class, ['enabled' => false])
            ->assertOk()
            ->assertStructuredContentPath('enabled', false);
        expect($fixture['stack']->fresh()->routines_enabled)->toBeFalse();
    });
});
