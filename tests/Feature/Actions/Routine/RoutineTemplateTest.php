<?php

use App\Actions\AgentRuntime\Helpers\RunSkills;
use App\Actions\Routine\Helpers\BuiltInRoutineSkills;
use App\Actions\Routine\ListRoutineTemplates;
use App\Enums\RoutineDeliveryKind;
use App\Enums\RoutinePermission;
use App\Enums\RoutineTemplate;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\CreateRoutine;
use App\Mcp\Tools\Personal\ListRoutineTemplates as ListRoutineTemplatesTool;
use App\Models\Skill;
use Illuminate\Support\Facades\File;

describe('routine templates', function (): void {
    it('lists every template with its built-in skill, schedule, delivery and safe permissions', function (): void {
        $templates = app(ListRoutineTemplates::class)->handle();
        $skills = app(BuiltInRoutineSkills::class);

        expect($templates->pluck('key')->all())->toBe(RoutineTemplate::cases());
        expect($templates->first()->name)->toBe('Weekly project status');
        expect($templates->first()->schedule_description)->toBe('Fridays at 08:00');
        expect($templates->first()->skill_names)->toBe(['project-status-report']);

        $standup = $templates->firstWhere('key', RoutineTemplate::DailyStandup);
        expect($standup->name)->toBe('Daily project standup');
        expect($standup->schedule_description)->toBe('Weekdays at 08:00');
        expect($standup->delivery_kind)->toBe(RoutineDeliveryKind::Email);
        expect($standup->skill_names)->toBe(['daily-standup']);

        foreach (RoutineTemplate::cases() as $template) {
            expect(File::exists(resource_path('routine-skills/'.$template->skillName().'.md')))->toBeTrue();
            expect($skills->find($template->skillName()))->not->toBeNull();

            // Templates never default any action to Do it.
            expect($template->permissions()->toStored())->not->toContain(RoutinePermission::DoIt->value);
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
            ->assertStructuredContentPath('skill_names', ['project-status-report'])
            ->assertStructuredContentPath('delivery.kind', 'inbox');
    });

    it('defaults daily standup to emailing the owner when a mailer is configured, and falls back to inbox without one', function (): void {
        $fixture = agentTaskFixture();

        // Without a real mailer (testing uses array), it falls back to inbox.
        PersonalServer::actingAs($fixture['user'])
            ->tool(CreateRoutine::class, [
                'template' => 'daily_standup',
                'agent' => $fixture['agent']->public_id,
                'scope' => $fixture['container']->public_id,
                'timezone' => 'Europe/Copenhagen',
            ])
            ->assertOk()
            ->assertStructuredContentPath('name', 'Daily project standup')
            ->assertStructuredContentPath('delivery.kind', 'inbox');

        // With a real mailer, it defaults to emailing the owner.
        config(['mail.default' => 'smtp']);

        PersonalServer::actingAs($fixture['user'])
            ->tool(CreateRoutine::class, [
                'template' => 'daily_standup',
                'agent' => $fixture['agent']->public_id,
                'scope' => $fixture['container']->public_id,
                'timezone' => 'Europe/Copenhagen',
            ])
            ->assertOk()
            ->assertStructuredContentPath('delivery.kind', 'email')
            ->assertStructuredContentPath('delivery.addresses', [$fixture['user']->email]);
    });

    it('applies template permissions and lets explicit overrides win', function (): void {
        $fixture = agentTaskFixture();

        PersonalServer::actingAs($fixture['user'])
            ->tool(CreateRoutine::class, [
                'template' => 'weekly_report_file',
                'agent' => $fixture['agent']->public_id,
                'scope' => $fixture['container']->public_id,
                'timezone' => 'Europe/Copenhagen',
            ])
            ->assertOk()
            ->assertStructuredContentPath('permissions.files', 'ask_first')
            ->assertStructuredContentPath('permissions.tasks', 'off');

        PersonalServer::actingAs($fixture['user'])
            ->tool(CreateRoutine::class, [
                'template' => 'chat_action_items',
                'agent' => $fixture['agent']->public_id,
                'scope' => $fixture['container']->public_id,
                'timezone' => 'Europe/Copenhagen',
                'permissions' => ['tasks' => 'off'],
            ])
            ->assertOk()
            ->assertStructuredContentPath('permissions.tasks', 'off');

        PersonalServer::actingAs($fixture['user'])
            ->tool(CreateRoutine::class, [
                'template' => 'overdue_check_in',
                'agent' => $fixture['agent']->public_id,
                'scope' => $fixture['container']->public_id,
                'timezone' => 'Europe/Copenhagen',
            ])
            ->assertOk()
            ->assertStructuredContentPath('permissions.comment', 'ask_first');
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
