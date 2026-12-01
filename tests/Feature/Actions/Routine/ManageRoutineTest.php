<?php

use App\Actions\Routine\Data\SetRoutinesEnabledData;
use App\Actions\Routine\DeleteRoutine;
use App\Actions\Routine\ListRoutineRuns;
use App\Actions\Routine\ListRoutines;
use App\Actions\Routine\PauseRoutine;
use App\Actions\Routine\ResumeRoutine;
use App\Actions\Routine\RunRoutineNow;
use App\Actions\Routine\SetRoutinesEnabled;
use App\Enums\AgentRunStatus;
use App\Enums\RoutineChangeKind;
use App\Enums\RoutineHistoryKind;
use App\Enums\RoutineStatus;
use App\Models\AiRoutine;
use App\Models\AiRoutineChange;
use App\Models\AiRoutineMiss;
use App\Models\AiRun;
use App\Models\User;

describe('PauseRoutine action', function (): void {
    it('pauses the owner\'s routine with no reason', function (): void {
        $fixture = routineFixture();

        $routine = app(PauseRoutine::class)->handle($fixture['user'], $fixture['routine']);

        expect($routine->status)->toBe(RoutineStatus::Paused);
        expect($routine->paused_reason)->toBeNull();
        expect($fixture['routine']->fresh()->next_run_at)->toBeNull();
    });

    it('says so when a stack admin pauses someone else\'s routine', function (): void {
        $fixture = routineFixture();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id, 'name' => 'Ada']);

        expect($admin->can('pause', $fixture['routine']))->toBeTrue();
        expect($admin->can('update', $fixture['routine']))->toBeFalse();

        $routine = app(PauseRoutine::class)->handle($admin, $fixture['routine']);

        expect($routine->paused_reason)->toBe('Paused by Ada, a stack admin.');
        expect($routine->can_edit)->toBeFalse();
        expect($routine->can_manage)->toBeTrue();
    });

    it('lets no other member see or pause a routine', function (): void {
        $fixture = routineFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        expect($member->can('view', $fixture['routine']))->toBeFalse();
        expect($member->can('pause', $fixture['routine']))->toBeFalse();
    });
});

describe('ResumeRoutine action', function (): void {
    it('resumes from now, with its reason and failures cleared', function (): void {
        $fixture = routineFixture(['status' => RoutineStatus::Paused, 'paused_reason' => 'Paused after 3 failed runs in a row.', 'failure_count' => 3, 'next_run_at' => null]);

        $routine = app(ResumeRoutine::class)->handle($fixture['user'], $fixture['routine']);

        expect($routine->status)->toBe(RoutineStatus::Active);
        expect($routine->paused_reason)->toBeNull();
        expect($routine->failure_count)->toBe(0);
        expect($fixture['routine']->fresh()->next_run_at->isFuture())->toBeTrue();
    });

    it('refuses while the routine can\'t run as it is', function (): void {
        $fixture = routineFixture(['status' => RoutineStatus::Paused]);
        $fixture['agent']->update(['active' => false]);

        expectValidationError(fn () => app(ResumeRoutine::class)->handle($fixture['user'], $fixture['routine']), 'routine');
    });

    it('refuses past the owner\'s limit of active routines', function (): void {
        $fixture = routineFixture(['status' => RoutineStatus::Paused]);
        AiRoutine::factory()->count(10)->forAgent($fixture['agent'])->create();

        expectValidationError(fn () => app(ResumeRoutine::class)->handle($fixture['user'], $fixture['routine']), 'routine');
    });
});

describe('RunRoutineNow action', function (): void {
    it('queues a run now and leaves the schedule as it is', function (): void {
        $fixture = routineFixture(['next_run_at' => now()->addDay()]);
        $nextRunAt = $fixture['routine']->next_run_at;

        $result = app(RunRoutineNow::class)->handle($fixture['user'], $fixture['routine']);

        $run = routineRuns($fixture['routine'])->sole();
        expect($result->run_public_id)->toBe($run->public_id);
        expect($run->status)->toBe(AgentRunStatus::Queued);
        expect($fixture['routine']->fresh()->next_run_at->equalTo($nextRunAt))->toBeTrue();
        expect(AiRoutineChange::query()->where('routine_id', $fixture['routine']->id)->sole()->change)->toBe(RoutineChangeKind::RanNow);
    });

    it('refuses while one of its runs is still going', function (): void {
        $fixture = routineFixture();
        app(RunRoutineNow::class)->handle($fixture['user'], $fixture['routine']);

        expectValidationError(fn () => app(RunRoutineNow::class)->handle($fixture['user'], $fixture['routine']), 'routine');
        expect(routineRuns($fixture['routine'])->count())->toBe(1);
    });

    it('refuses while routines are off for the stack', function (): void {
        $fixture = routineFixture();
        $fixture['stack']->update(['routines_enabled' => false]);

        expectValidationError(fn () => app(RunRoutineNow::class)->handle($fixture['user'], $fixture['routine']), 'routine');
    });
});

describe('DeleteRoutine action', function (): void {
    it('deletes the routine so it never starts again, and keeps its runs', function (): void {
        $fixture = routineFixture();
        app(RunRoutineNow::class)->handle($fixture['user'], $fixture['routine']);

        app(DeleteRoutine::class)->handle($fixture['user'], $fixture['routine']);

        expect(AiRoutine::query()->find($fixture['routine']->id))->toBeNull();
        expect(routineRuns($fixture['routine'])->count())->toBe(1);
        expect(AiRoutineChange::query()->where('routine_id', $fixture['routine']->id)->latest('id')->first()->change)->toBe(RoutineChangeKind::Deleted);
    });
});

describe('ListRoutines and ListRoutineRuns actions', function (): void {
    it('lists the person\'s own routines, and all of the stack\'s for an admin who asks', function (): void {
        $fixture = routineFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        expect(app(ListRoutines::class)->handle($member)->all())->toBe([]);
        expect(app(ListRoutines::class)->handle($member, wholeStack: true)->all())->toBe([]);
        expect(app(ListRoutines::class)->handle($fixture['user'])->pluck('public_id')->all())->toBe([$fixture['routine']->public_id]);

        $admin = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);
        expect(app(ListRoutines::class)->handle($admin, wholeStack: true)->pluck('public_id')->all())->toBe([$fixture['routine']->public_id]);
    });

    it('lists and counts an agent\'s routines the viewer may see', function (): void {
        $fixture = routineFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $agentId = (int) $fixture['agent']->id;

        expect(app(ListRoutines::class)->forAgent($fixture['user'], $agentId)->pluck('public_id')->all())->toBe([$fixture['routine']->public_id]);
        expect(app(ListRoutines::class)->countForAgent($fixture['user'], $agentId))->toBe(1);
        expect(app(ListRoutines::class)->countForAgent($member, $agentId))->toBe(0);
    });

    it('shows its history newest first, with missed times, and the answers only to the owner', function (): void {
        $fixture = routineFixture();
        AiRoutineMiss::create(['routine_id' => $fixture['routine']->id, 'stack_id' => $fixture['stack']->id, 'due_at' => now()->subDays(2)]);
        $run = AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'requested_by' => $fixture['user']->id,
            'routine_id' => $fixture['routine']->id,
            'status' => AgentRunStatus::Succeeded,
            'summary' => 'All on track.',
        ]);

        $history = app(ListRoutineRuns::class)->handle($fixture['user'], $fixture['routine']);

        expect(array_map(fn ($entry) => $entry->kind, $history->runs))->toBe([RoutineHistoryKind::Run, RoutineHistoryKind::Missed]);
        expect($history->runs[0]->run_public_id)->toBe($run->public_id);
        expect($history->runs[0]->answer)->toBe('All on track.');
        expect($history->has_more)->toBeFalse();

        $admin = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);
        expect(app(ListRoutineRuns::class)->handle($admin, $fixture['routine'])->runs[0]->answer)->toBeNull();
    });

    it('pages its history', function (): void {
        $fixture = routineFixture();
        AiRoutineMiss::create(['routine_id' => $fixture['routine']->id, 'stack_id' => $fixture['stack']->id, 'due_at' => now()->subDays(3)]);
        AiRun::factory()->count(2)->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'requested_by' => $fixture['user']->id,
            'routine_id' => $fixture['routine']->id,
            'status' => AgentRunStatus::Succeeded,
        ]);

        $first = app(ListRoutineRuns::class)->handle($fixture['user'], $fixture['routine'], perPage: 2);
        $second = app(ListRoutineRuns::class)->handle($fixture['user'], $fixture['routine'], page: 2, perPage: 2);

        expect(array_map(fn ($entry) => $entry->kind, $first->runs))->toBe([RoutineHistoryKind::Run, RoutineHistoryKind::Run]);
        expect($first->has_more)->toBeTrue();
        expect(array_map(fn ($entry) => $entry->kind, $second->runs))->toBe([RoutineHistoryKind::Missed]);
        expect($second->has_more)->toBeFalse();
    });
});

describe('SetRoutinesEnabled action', function (): void {
    it('turns routines off for the admin\'s stack only, leaving routines as they are', function (): void {
        $fixture = routineFixture();
        $other = routineFixture();

        $settings = app(SetRoutinesEnabled::class)->handle($fixture['user'], SetRoutinesEnabledData::from(['enabled' => false]));

        expect($settings->enabled)->toBeFalse();
        expect($fixture['stack']->fresh()->routines_enabled)->toBeFalse();
        expect($other['stack']->fresh()->routines_enabled)->toBeTrue();
        expect($fixture['routine']->fresh()->status)->toBe(RoutineStatus::Active);
    });

    it('is for stack admins only', function (): void {
        $fixture = routineFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        expect($member->can('manage-stack-routines'))->toBeFalse();
        expect($fixture['user']->can('manage-stack-routines'))->toBeTrue();
    });
});
