<?php

use App\Actions\Routine\Data\UpdateRoutineData;
use App\Actions\Routine\GetRoutine;
use App\Actions\Routine\UpdateRoutine;
use App\Enums\RoutineAction;
use App\Enums\RoutineChangeKind;
use App\Models\AiRoutineChange;

/**
 * The routine's settings as they are, with these changes.
 *
 * @param  array<string, mixed>  $fixture
 * @param  array<string, mixed>  $changes
 */
function updateRoutineInput(array $fixture, array $changes = []): UpdateRoutineData
{
    $routine = $fixture['routine'];

    return UpdateRoutineData::validateAndCreate([
        'agent_public_id' => $fixture['agent']->public_id,
        'name' => $routine->name,
        'instructions' => $routine->instructions,
        'schedule' => $routine->schedule,
        'container_public_id' => $fixture['container']->public_id,
        'permissions' => $routine->permissions,
        'delivery' => $routine->delivery,
        ...$changes,
    ]);
}

describe('UpdateRoutine action', function (): void {
    it('changes the schedule and moves the next run to the new schedule', function (): void {
        $fixture = routineFixture(['next_run_at' => now()->addDays(3)]);
        $fixture['routine']->update(['container_id' => $fixture['container']->id]);

        $routine = app(UpdateRoutine::class)->handle($fixture['user'], $fixture['routine'], updateRoutineInput($fixture, [
            'schedule' => ['frequency' => 'hourly', 'interval' => 1, 'timezone' => 'UTC'],
        ]));

        expect($routine->schedule_description)->toBe('Every hour');
        expect($fixture['routine']->fresh()->next_run_at->lessThanOrEqualTo(now()->addHour()))->toBeTrue();
    });

    it('logs the fields it changed and any action newly set to Do it', function (): void {
        $fixture = routineFixture();
        $fixture['routine']->update(['container_id' => $fixture['container']->id]);

        app(UpdateRoutine::class)->handle($fixture['user'], $fixture['routine'], updateRoutineInput($fixture, [
            'name' => 'New name',
            'permissions' => ['comment' => 'do_it', 'tasks' => 'off', 'statuses' => 'off', 'chat' => 'off'],
        ]));

        $change = AiRoutineChange::query()->where('routine_id', $fixture['routine']->id)->sole();
        expect($change->change)->toBe(RoutineChangeKind::Updated);
        expect($change->details)->toBe(['fields' => ['name', 'permissions'], 'do_it' => ['comment']]);

        $logged = app(GetRoutine::class)->handle($fixture['user'], $fixture['routine'])->changes[0];
        expect($logged->fields)->toBe(['name', 'permissions']);
        expect($logged->do_it)->toBe([RoutineAction::Comment]);
    });

    it('logs nothing when nothing changed', function (): void {
        $fixture = routineFixture();
        $fixture['routine']->update(['container_id' => $fixture['container']->id]);

        app(UpdateRoutine::class)->handle($fixture['user'], $fixture['routine'], updateRoutineInput($fixture));

        expect(AiRoutineChange::query()->where('routine_id', $fixture['routine']->id)->exists())->toBeFalse();
    });

    it('checks the new settings as creating does', function (): void {
        $fixture = routineFixture();

        expectValidationError(fn () => app(UpdateRoutine::class)->handle($fixture['user'], $fixture['routine'], updateRoutineInput($fixture, [
            'container_public_id' => null,
            'permissions' => ['tasks' => 'ask_first'],
        ])), 'permissions.tasks');
    });
});
