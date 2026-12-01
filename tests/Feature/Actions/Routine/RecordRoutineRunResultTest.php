<?php

use App\Actions\Routine\RecordRoutineRunResult;
use App\Enums\AgentRunStatus;
use App\Enums\RoutineStatus;
use App\Models\AiRoutine;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationMessage;

/**
 * A finished run of the fixture's routine.
 *
 * @param  array<string, mixed>  $fixture
 */
function finishedRoutineRun(array $fixture, AgentRunStatus $status): AiRun
{
    return AiRun::factory()->create([
        'stack_id' => $fixture['stack']->id,
        'agent_id' => $fixture['agent']->id,
        'requested_by' => $fixture['user']->id,
        'routine_id' => $fixture['routine']->id,
        'status' => $status,
    ]);
}

describe('RecordRoutineRunResult action', function (): void {
    it('counts a failed run, and clears the count on a successful one', function (): void {
        $fixture = routineFixture();
        $record = app(RecordRoutineRunResult::class);

        $record->handle(finishedRoutineRun($fixture, AgentRunStatus::Failed));
        $record->handle(finishedRoutineRun($fixture, AgentRunStatus::Failed));

        expect($fixture['routine']->fresh()->failure_count)->toBe(2);

        $record->handle(finishedRoutineRun($fixture, AgentRunStatus::Succeeded));

        expect($fixture['routine']->fresh()->failure_count)->toBe(0);
        expect($fixture['routine']->fresh()->status)->toBe(RoutineStatus::Active);
    });

    it('pauses the routine after 3 failed runs in a row and tells the owner', function (): void {
        $fixture = routineFixture(['name' => 'Launch status']);
        $record = app(RecordRoutineRunResult::class);

        foreach (range(1, RecordRoutineRunResult::MAX_FAILURES_IN_A_ROW) as $ignored) {
            $record->handle(finishedRoutineRun($fixture, AgentRunStatus::Failed));
        }

        $routine = $fixture['routine']->fresh();
        expect($routine->status)->toBe(RoutineStatus::Paused);
        expect($routine->paused_reason)->toBe('Paused after 3 failed runs in a row.');
        expect($routine->next_run_at)->toBeNull();

        $inbox = Conversation::query()->where('pair_key', Conversation::pairKey($fixture['user'], $fixture['agent']->user))->sole();
        expect(ConversationMessage::query()->where('conversation_id', $inbox->id)->sole()->body)
            ->toBe('I paused the routine “Launch status”. Paused after 3 failed runs in a row.');
    });

    it('does not count a cancelled run', function (): void {
        $fixture = routineFixture(['failure_count' => 2]);

        app(RecordRoutineRunResult::class)->handle(finishedRoutineRun($fixture, AgentRunStatus::Cancelled));

        expect($fixture['routine']->fresh()->failure_count)->toBe(2);
        expect($fixture['routine']->fresh()->status)->toBe(RoutineStatus::Active);
    });

    it('counts a routine\'s run that fails when its runtime reports it', function (): void {
        $fixture = routineFixture(['failure_count' => 2]);

        finishRun($fixture, AgentRunStatus::Failed, errorCode: 'timeout');

        $routine = AiRoutine::query()->findOrFail($fixture['routine']->id);
        expect($routine->failure_count)->toBe(3);
        expect($routine->status)->toBe(RoutineStatus::Paused);
    });
});
