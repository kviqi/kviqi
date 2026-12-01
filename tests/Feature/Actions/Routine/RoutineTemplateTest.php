<?php

use App\Actions\AgentRuntime\Helpers\RunSkills;
use App\Actions\Routine\ListRoutineTemplates;
use App\Enums\RoutineTemplate;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\CreateRoutine;
use App\Mcp\Tools\Personal\ListRoutineTemplates as ListRoutineTemplatesTool;
use App\Models\Skill;
use Illuminate\Support\Facades\File;

describe('routine templates', function (): void {
    it('lists the four templates with their built-in skills, each of which exists', function (): void {
        $templates = app(ListRoutineTemplates::class)->handle();

        expect($templates->pluck('key')->all())->toBe(RoutineTemplate::cases());
        expect($templates->first()->name)->toBe('Weekly project status');
        expect($templates->first()->schedule_description)->toBe('Fridays at 08:00');
        expect($templates->first()->skill_names)->toBe(['project-status-report']);

        foreach (RoutineTemplate::cases() as $template) {
            expect(File::exists(resource_path('routine-skills/'.$template->skillName().'.md')))->toBeTrue();
        }
    });

    it('makes a routine from a template through the personal MCP', function (): void {
        $fixture = agentTaskFixture();

        PersonalServer::actingAs($fixture['user'])->tool(ListRoutineTemplatesTool::class, [])
            ->assertOk()
            ->assertStructuredContentPath('templates.0.key', 'weekly_project_status');

        PersonalServer::actingAs($fixture['user'])
            ->tool(CreateRoutine::class, [
                'template' => 'weekly_project_status',
                'agent' => $fixture['agent']->public_id,
                'scope' => $fixture['container']->public_id,
                'timezone' => 'Europe/Copenhagen',
            ])
            ->assertOk()
            ->assertStructuredContentPath('name', 'Weekly project status')
            ->assertStructuredContentPath('schedule_description', 'Fridays at 08:00')
            ->assertStructuredContentPath('schedule.timezone', 'Europe/Copenhagen')
            ->assertStructuredContentPath('skill_names', ['project-status-report']);
    });

    it('needs a scope for a template', function (): void {
        $fixture = agentTaskFixture();

        PersonalServer::actingAs($fixture['user'])
            ->tool(CreateRoutine::class, ['template' => 'daily_stale_tasks', 'agent' => $fixture['agent']->public_id, 'timezone' => 'UTC'])
            ->assertHasErrors(['A template reports on one project']);
    });

    it('needs a time zone for a template\'s schedule', function (): void {
        $fixture = agentTaskFixture();

        PersonalServer::actingAs($fixture['user'])
            ->tool(CreateRoutine::class, ['template' => 'daily_stale_tasks', 'agent' => $fixture['agent']->public_id, 'scope' => $fixture['container']->public_id])
            ->assertHasErrors(['Give the time zone']);
    });
});

describe('built-in skills', function (): void {
    it('reach a routine\'s run that names them', function (): void {
        $fixture = routineFixture(['skill_names' => ['stale-tasks']]);

        $skills = syncAgentRuntime($fixture)->claims[0]->skills;

        $staleTasks = collect($skills)->firstWhere('name', 'stale-tasks');
        expect($staleTasks->description)->toStartWith('Use when listing');
        expect($staleTasks->instructions)->toStartWith('# Stale tasks')->toContain('get_project');
    });

    it('lose to a workspace skill of the same name', function (): void {
        $fixture = routineFixture(['skill_names' => ['stale-tasks']]);
        Skill::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'stale-tasks', 'instructions' => 'Our own way.']);

        $skills = collect(syncAgentRuntime($fixture)->claims[0]->skills)->where('name', 'stale-tasks');

        expect($skills)->toHaveCount(1);
        expect($skills->first()->instructions)->toBe('Our own way.');
    });

    it('reach only routine runs', function (): void {
        $fixture = routineFixture(['skill_names' => ['stale-tasks']]);
        syncAgentRuntime($fixture);
        $run = routineRuns($fixture['routine'])->sole();
        $run->routine_id = null;

        expect(collect(app(RunSkills::class)->handle($run))->where('name', 'stale-tasks'))->toBeEmpty();
    });
});
