<?php

use App\Actions\Routine\CreateRoutine;
use App\Actions\Routine\Data\CreateRoutineData;
use App\Actions\Routine\Helpers\EnsureRoutineLimits;
use App\Enums\AgentKind;
use App\Enums\ContainerVisibility;
use App\Enums\RoutineChangeKind;
use App\Enums\RoutinePermission;
use App\Enums\RoutineStatus;
use App\Models\AiAgent;
use App\Models\AiRoutine;
use App\Models\AiRoutineChange;
use App\Models\AiRuntime;
use App\Models\Conversation;
use App\Models\Skill;
use App\Models\Task;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * A member of a stack with their own general agent, a project they are invited to with a task
 * in it, and a project they are not invited to.
 *
 * @return array<string, mixed>
 */
function routineCreateFixture(): array
{
    $fixture = taskFixture();
    $fixture['member'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['container']->update(['visibility' => ContainerVisibility::Invited]);
    $fixture['container']->users()->attach($fixture['member']);
    $fixture['task'] = Task::factory()->for($fixture['container'])->for($fixture['open'], 'status')->create(['title' => 'Write the notes']);
    $fixture['agent'] = AiAgent::factory()->ownedBy($fixture['member'])->create(['kind' => AgentKind::General, 'name' => 'Rune']);
    $fixture['hidden'] = secondaryTaskContainerFixture($fixture['stack']);
    $fixture['hidden']['container']->update(['visibility' => ContainerVisibility::Invited]);

    return $fixture;
}

/**
 * @param  array<string, mixed>  $fixture
 * @param  array<string, mixed>  $overrides
 */
function createRoutineInput(array $fixture, array $overrides = []): CreateRoutineData
{
    return CreateRoutineData::validateAndCreate([
        'agent_public_id' => $fixture['agent']->public_id,
        'name' => 'Launch status',
        'instructions' => 'Write the status of this project.',
        'schedule' => ['frequency' => 'weekly', 'days' => [5], 'time' => '08:00', 'timezone' => 'Europe/Copenhagen'],
        ...$overrides,
    ]);
}

describe('CreateRoutine action', function (): void {
    it('makes an active routine due at its next time, and logs it', function (): void {
        $fixture = routineCreateFixture();

        $routine = app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture, [
            'container_public_id' => $fixture['container']->public_id,
            'permissions' => ['comment' => 'do_it', 'tasks' => 'ask_first'],
        ]));

        $stored = AiRoutine::query()->where('public_id', $routine->public_id)->sole();
        expect($routine->status)->toBe(RoutineStatus::Active);
        expect($routine->schedule_description)->toBe('Fridays at 08:00');
        expect($routine->scope->public_id)->toBe($fixture['container']->public_id);
        expect($routine->permissions->comment)->toBe(RoutinePermission::DoIt);
        expect($routine->permissions->statuses)->toBe(RoutinePermission::Off);
        expect($routine->is_own)->toBeTrue();
        expect($stored->owner_user_id)->toBe($fixture['member']->id);
        expect($stored->delivery)->toBe(['kind' => 'inbox', 'conversation' => null, 'task' => null, 'addresses' => null]);
        expect($stored->next_run_at->isFriday())->toBeTrue();
        expect($stored->next_run_at->isFuture())->toBeTrue();

        $change = AiRoutineChange::query()->where('routine_id', $stored->id)->sole();
        expect($change->change)->toBe(RoutineChangeKind::Created);
        expect($change->details)->toBe(['do_it' => ['comment']]);
    });

    it('rejects a schedule that misses what its frequency needs', function (array $schedule, string $error): void {
        $fixture = routineCreateFixture();

        expectValidationError(fn () => createRoutineInput($fixture, ['schedule' => $schedule]), $error);
    })->with([
        'hourly without interval' => [['frequency' => 'hourly', 'timezone' => 'UTC'], 'schedule.interval'],
        'more often than hourly' => [['frequency' => 'hourly', 'interval' => 0, 'timezone' => 'UTC'], 'schedule.interval'],
        'an interval that does not divide a day' => [['frequency' => 'hourly', 'interval' => 5, 'timezone' => 'UTC'], 'schedule.interval'],
        'daily without time' => [['frequency' => 'daily', 'timezone' => 'UTC'], 'schedule.time'],
        'a time that is not HH:MM' => [['frequency' => 'daily', 'time' => '8am', 'timezone' => 'UTC'], 'schedule.time'],
        'weekly without days' => [['frequency' => 'weekly', 'time' => '08:00', 'timezone' => 'UTC'], 'schedule.days'],
        'weekly on day 8' => [['frequency' => 'weekly', 'days' => [8], 'time' => '08:00', 'timezone' => 'UTC'], 'schedule.days.0'],
        'monthly on day 32' => [['frequency' => 'monthly', 'day_of_month' => 32, 'time' => '08:00', 'timezone' => 'UTC'], 'schedule.day_of_month'],
        'no time zone' => [['frequency' => 'daily', 'time' => '08:00'], 'schedule.timezone'],
        'an unknown time zone' => [['frequency' => 'daily', 'time' => '08:00', 'timezone' => 'Mars/Olympus'], 'schedule.timezone'],
    ]);

    it('rejects an unknown permission', function (): void {
        $fixture = routineCreateFixture();

        expectValidationError(fn () => createRoutineInput($fixture, ['permissions' => ['comment' => 'always']]), 'permissions.comment');
    });

    it('refuses an agent the owner may not run', function (): void {
        $fixture = routineCreateFixture();
        $someoneElses = AiAgent::factory()->ownedBy(User::factory()->create(['stack_id' => $fixture['stack']->id]))->create(['kind' => AgentKind::General]);

        expectValidationError(fn () => app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture, [
            'agent_public_id' => $someoneElses->public_id,
        ])), 'agent_public_id');
    });

    it('accepts a general agent on a shared runtime', function (): void {
        $fixture = routineCreateFixture();
        $shared = AiAgent::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'kind' => AgentKind::General,
            'runtime_id' => AiRuntime::factory()->shared()->create(['stack_id' => $fixture['stack']->id]),
        ]);

        $routine = app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture, ['agent_public_id' => $shared->public_id]));

        expect($routine->agent->public_id)->toBe($shared->public_id);
    });

    it('refuses a coding agent, since routines don\'t change code', function (): void {
        $fixture = routineCreateFixture();
        $fixture['agent']->update(['kind' => AgentKind::Coding]);

        expectValidationError(fn () => app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture)), 'agent_public_id');
    });

    it('refuses a scope the owner cannot see', function (): void {
        $fixture = routineCreateFixture();

        expectValidationError(fn () => app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture, [
            'container_public_id' => $fixture['hidden']['container']->public_id,
        ])), 'container_public_id');
    });

    it('refuses actions on tasks without a scope', function (): void {
        $fixture = routineCreateFixture();

        expectValidationError(fn () => app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture, [
            'permissions' => ['statuses' => 'do_it'],
        ])), 'permissions.statuses');
    });

    it('lets chat on without a scope', function (): void {
        $fixture = routineCreateFixture();

        $routine = app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture, ['permissions' => ['chat' => 'ask_first']]));

        expect($routine->permissions->chat)->toBe(RoutinePermission::AskFirst);
    });

    it('delivers to a chat only when the owner is in it', function (): void {
        $fixture = routineCreateFixture();
        $theirs = Conversation::factory()->channel($fixture['member'])->create(['title' => 'launch']);
        $notTheirs = Conversation::factory()->channel(User::factory()->create(['stack_id' => $fixture['stack']->id]))->create();

        $routine = app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture, [
            'delivery' => ['kind' => 'channel', 'conversation' => $theirs->public_id],
        ]));

        expect($routine->delivery_target_name)->toBe('launch');
        expectValidationError(fn () => app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture, [
            'delivery' => ['kind' => 'channel', 'conversation' => $notTheirs->public_id],
        ])), 'delivery.conversation');
    });

    it('delivers to a task only inside its scope', function (): void {
        $fixture = routineCreateFixture();
        $stackWide = secondaryTaskContainerFixture($fixture['stack']);
        $outside = Task::factory()->for($stackWide['container'])->for($stackWide['open'], 'status')->create();

        $routine = app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture, [
            'container_public_id' => $fixture['container']->public_id,
            'delivery' => ['kind' => 'task', 'task' => $fixture['task']->public_id],
        ]));

        expect($routine->delivery_target_name)->toBe('Write the notes');
        expectValidationError(fn () => app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture, [
            'container_public_id' => $fixture['container']->public_id,
            'delivery' => ['kind' => 'task', 'task' => $outside->public_id],
        ])), 'delivery.task');
    });

    it('needs the task id to deliver to a task', function (): void {
        $fixture = routineCreateFixture();

        expectValidationError(fn () => createRoutineInput($fixture, ['delivery' => ['kind' => 'task']]), 'delivery.task');
    });

    it('takes only skills the agent already gets', function (): void {
        $fixture = routineCreateFixture();
        Skill::factory()->create(['stack_id' => $fixture['stack']->id, 'name' => 'status-report']);

        $routine = app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture, ['skill_names' => ['status-report']]));

        expect($routine->skill_names)->toBe(['status-report']);
        expectValidationError(fn () => app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture, [
            'skill_names' => ['made-up'],
        ])), 'skill_names');
    });

    it('refuses while routines are off for the stack', function (): void {
        $fixture = routineCreateFixture();
        $fixture['stack']->update(['routines_enabled' => false]);

        expectValidationError(fn () => app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture)), 'routine');
    });

    it('allows at most 10 active routines per person', function (): void {
        $fixture = routineCreateFixture();
        AiRoutine::factory()->count(EnsureRoutineLimits::MAX_ACTIVE_PER_PERSON)->forAgent($fixture['agent'])->create();
        AiRoutine::factory()->forAgent($fixture['agent'])->create(['status' => RoutineStatus::Paused]);

        try {
            app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture));
            $this->fail('Expected the limit to apply.');
        } catch (ValidationException $exception) {
            expect($exception->errors()['routine'][0])->toContain('You already have 10 active routines');
        }
    });

    it('allows at most 50 active routines per stack', function (): void {
        $fixture = routineCreateFixture();
        $someoneElse = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        AiRoutine::factory()->count(EnsureRoutineLimits::MAX_ACTIVE_PER_STACK)->forAgent($fixture['agent'])->create(['owner_user_id' => $someoneElse->id]);

        try {
            app(CreateRoutine::class)->handle($fixture['member'], createRoutineInput($fixture));
            $this->fail('Expected the limit to apply.');
        } catch (ValidationException $exception) {
            expect($exception->errors()['routine'][0])->toContain('This workspace already has 50 active routines');
        }
    });
});
