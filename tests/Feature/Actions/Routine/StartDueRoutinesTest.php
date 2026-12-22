<?php

use App\Actions\AgentRuntime\SyncRuntime;
use App\Actions\Routine\RunRoutineNow;
use App\Enums\AgentKind;
use App\Enums\AgentRunStatus;
use App\Enums\ContainerVisibility;
use App\Enums\GatewayTool;
use App\Enums\RoutineChangeKind;
use App\Enums\RoutineMissReason;
use App\Enums\RoutinePermission;
use App\Enums\RoutineStatus;
use App\Models\AiAgent;
use App\Models\AiRoutine;
use App\Models\AiRoutineChange;
use App\Models\AiRoutineMiss;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Status;
use App\Models\TaskComment;
use App\Models\Todo;
use App\Models\User;

/**
 * The person's direct conversation with the fixture's agent, if there is one yet.
 *
 * @param  array<string, mixed>  $fixture
 */
function routineInbox(array $fixture): ?Conversation
{
    return Conversation::query()->withoutGlobalScope('stack')->where('pair_key', Conversation::pairKey($fixture['user'], $fixture['agent']->user))->first();
}

/**
 * @param  array<string, mixed>  $fixture
 * @return list<string>
 */
function routineInboxMessages(array $fixture): array
{
    $inbox = routineInbox($fixture);

    return $inbox === null ? [] : ConversationMessage::query()->where('conversation_id', $inbox->id)->orderBy('id')->pluck('body')->all();
}

describe('starting due routines when a runtime syncs', function (): void {
    it('queues a run in the owner\'s inbox and claims it in the same sync', function (): void {
        $fixture = routineFixture(['name' => 'Launch status', 'instructions' => 'Write the launch status.']);

        $result = syncAgentRuntime($fixture);

        $run = routineRuns($fixture['routine'])->sole();
        $routine = $fixture['routine']->fresh();
        expect($result->claims)->toHaveCount(1);
        expect($result->claims[0]->run)->toBe($run->public_id);
        expect($run->status)->toBe(AgentRunStatus::Running);
        expect($run->requested_by)->toBe($fixture['user']->id);
        expect($run->conversation_id)->toBe(routineInbox($fixture)->id);
        expect($run->prompt)->toStartWith('Write the launch status.');
        expect($run->prompt)->toContain('routine "Launch status"');
        expect($run->prompt)->toContain('to the owner\'s inbox');
        expect($run->context_snapshot['routine']['name'])->toBe('Launch status');
        expect($routine->last_run_id)->toBe($run->id);
        expect($routine->next_run_at->isFuture())->toBeTrue();
    });

    it('waits until the routine is due', function (): void {
        $fixture = routineFixture(['next_run_at' => now()->addHour()]);

        expect(syncAgentRuntime($fixture)->claims)->toBe([]);
        expect(routineRuns($fixture['routine'])->exists())->toBeFalse();
    });

    it('starts each due time only once over two syncs', function (): void {
        $fixture = routineFixture();

        syncAgentRuntime($fixture);
        syncAgentRuntime($fixture, capacity: 3);

        expect(routineRuns($fixture['routine'])->count())->toBe(1);
    });

    it('never stacks a run on one still going', function (): void {
        $fixture = routineFixture();
        $dueAt = $fixture['routine']->next_run_at;
        AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'requested_by' => $fixture['user']->id,
            'routine_id' => $fixture['routine']->id,
            'status' => AgentRunStatus::Running,
        ]);

        syncAgentRuntime($fixture, capacity: 3);

        expect(routineRuns($fixture['routine'])->count())->toBe(1);
        expect($fixture['routine']->fresh()->next_run_at->equalTo($dueAt))->toBeTrue();
    });

    it('starts at most one routine per agent in a sync, oldest first', function (): void {
        $fixture = routineFixture(['next_run_at' => now()->subHours(2)]);
        $newer = AiRoutine::factory()->forAgent($fixture['agent'])->create(['next_run_at' => now()->subHour()]);

        expect(syncAgentRuntime($fixture, capacity: 3)->claims)->toHaveCount(1);

        expect(routineRuns($fixture['routine'])->count())->toBe(1);
        expect(routineRuns($newer)->exists())->toBeFalse();
    });

    it('starts nothing while routines are off for the stack, and leaves the routine as it is', function (): void {
        $fixture = routineFixture();
        $fixture['stack']->update(['routines_enabled' => false]);

        expect(syncAgentRuntime($fixture)->claims)->toBe([]);

        expect(routineRuns($fixture['routine'])->exists())->toBeFalse();
        expect($fixture['routine']->fresh()->status)->toBe(RoutineStatus::Active);
    });

    it('starts no second run when one was started by hand', function (): void {
        $fixture = routineFixture();
        app(RunRoutineNow::class)->handle($fixture['user'], $fixture['routine']);

        syncAgentRuntime($fixture, capacity: 3);

        expect(routineRuns($fixture['routine'])->count())->toBe(1);
    });

    it('starts nothing for a paused routine', function (): void {
        $fixture = routineFixture(['status' => RoutineStatus::Paused]);

        expect(syncAgentRuntime($fixture)->claims)->toBe([]);
    });

    it('still runs a routine less than 12 hours late', function (): void {
        $fixture = routineFixture(['next_run_at' => now()->subHours(11)]);

        syncAgentRuntime($fixture);

        expect(routineRuns($fixture['routine'])->count())->toBe(1);
        expect(AiRoutineMiss::query()->where('routine_id', $fixture['routine']->id)->exists())->toBeFalse();
    });

    it('skips a routine more than 12 hours late to its next time, and tells the owner once', function (): void {
        $fixture = routineFixture(['name' => 'Launch status', 'next_run_at' => now()->subHours(13)]);

        expect(syncAgentRuntime($fixture)->claims)->toBe([]);

        $routine = $fixture['routine']->fresh();
        expect(routineRuns($routine)->exists())->toBeFalse();
        expect(AiRoutineMiss::query()->where('routine_id', $routine->id)->count())->toBe(1);
        expect($routine->next_run_at->isFuture())->toBeTrue();
        expect(routineInboxMessages($fixture))->toHaveCount(1);
        expect(routineInboxMessages($fixture)[0])->toContain('Skipped “Launch status”')->toContain("Frank's machine was off");
        expect(AiRoutineMiss::query()->where('routine_id', $routine->id)->sole()->reason)->toBe(RoutineMissReason::MachineOff);

        $routine->update(['next_run_at' => now()->subHours(13)]);
        syncAgentRuntime($fixture);

        expect(AiRoutineMiss::query()->where('routine_id', $routine->id)->count())->toBe(2);
        expect(routineInboxMessages($fixture))->toHaveCount(1);
    });

    it('says the previous run was still going when that is why it was skipped', function (): void {
        $fixture = routineFixture(['name' => 'Launch status', 'next_run_at' => now()->subHours(13)]);
        AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'requested_by' => $fixture['user']->id,
            'routine_id' => $fixture['routine']->id,
            'status' => AgentRunStatus::Succeeded,
            'created_at' => now()->subHours(14),
            'updated_at' => now()->subMinutes(5),
        ]);

        syncAgentRuntime($fixture);

        expect(AiRoutineMiss::query()->where('routine_id', $fixture['routine']->id)->sole()->reason)->toBe(RoutineMissReason::RunStillGoing);
        expect(routineInboxMessages($fixture)[0])->toContain('its previous run was still going')->not->toContain('machine was off');
    });

    it('skips an hourly routine later than its interval, when that is shorter than 12 hours', function (): void {
        $schedule = ['frequency' => 'hourly', 'timezone' => 'UTC', 'interval' => 2, 'time' => null, 'days' => null, 'day_of_month' => null];
        $late = routineFixture(['schedule' => $schedule, 'next_run_at' => now()->subHours(3)]);
        $onTime = routineFixture(['schedule' => $schedule, 'next_run_at' => now()->subHour()]);

        syncAgentRuntime($late);
        syncAgentRuntime($onTime);

        expect(routineRuns($late['routine'])->exists())->toBeFalse();
        expect(AiRoutineMiss::query()->where('routine_id', $late['routine']->id)->count())->toBe(1);
        expect(routineRuns($onTime['routine'])->count())->toBe(1);
    });

    it('pauses the routine and says why when its owner can no longer run the agent', function (): void {
        $fixture = routineFixture(['name' => 'Launch status']);
        $fixture['agent']->update(['active' => false]);

        expect(syncAgentRuntime($fixture)->claims)->toBe([]);

        $routine = $fixture['routine']->fresh();
        expect($routine->status)->toBe(RoutineStatus::Paused);
        expect($routine->paused_reason)->toBe('Paused because its owner can no longer run its agent.');
        expect(routineRuns($routine)->exists())->toBeFalse();
        expect(routineInboxMessages($fixture)[0])->toContain('I paused the routine “Launch status”');
        expect(AiRoutineChange::query()->where('routine_id', $routine->id)->sole()->change)->toBe(RoutineChangeKind::Paused);
    });

    it('pauses the routine when its owner has left the stack', function (): void {
        $fixture = routineFixture();
        $fixture['user']->update(['stack_id' => null]);

        syncAgentRuntime($fixture);

        expect($fixture['routine']->fresh()->paused_reason)->toBe('Paused because its owner is no longer in the workspace.');
        expect(routineInboxMessages($fixture))->toBe([]);
    });

    it('pauses the routine when its owner can no longer see its scope', function (): void {
        $fixture = routineFixture();
        $member = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $agent = AiAgent::factory()->ownedBy($member)->create(['kind' => AgentKind::General]);
        $hidden = secondaryTaskContainerFixture($fixture['stack']);
        $hidden['container']->update(['visibility' => ContainerVisibility::Invited]);
        $routine = AiRoutine::factory()->forAgent($agent)->due()->scopedTo($hidden['container'])->create();

        app(SyncRuntime::class)->handle($agent->runtime, runtimeSyncData());

        expect($routine->fresh()->paused_reason)->toBe('Paused because its owner can no longer see its project.');
    });

    it('answers on a task when the routine delivers there', function (): void {
        $fixture = routineFixture();
        $fixture['routine']->update(['delivery' => ['kind' => 'task', 'task' => $fixture['task']->public_id, 'conversation' => null]]);

        syncAgentRuntime($fixture);

        $run = routineRuns($fixture['routine'])->sole();
        expect($run->task_id)->toBe($fixture['task']->id);
        expect($run->conversation_id)->toBeNull();
        expect($run->prompt)->toContain('as a comment on the task "Pick a database"');
    });

    it('leaves the task it delivers to where it is, and gives the owner no todo, from start to finish', function (): void {
        $fixture = routineFixture();
        $fixture['routine']->update(['delivery' => ['kind' => 'task', 'task' => $fixture['task']->public_id, 'conversation' => null]]);
        $working = Status::factory()->for($fixture['set'])->create(['key' => 'working', 'sort_order' => 1]);
        $fixture['done']->update(['sort_order' => 2]);
        saveAgentLanes($fixture, $fixture['agent'], ['start_status_key' => $working->key, 'done_status_key' => $fixture['done']->key]);
        $statusId = $fixture['task']->status_id;

        $attempt = syncAgentRuntime($fixture)->claims[0]->attempt;

        expect($fixture['task']->fresh()->status_id)->toBe($statusId);

        syncAgentRuntime($fixture, attempts: [['attempt' => $attempt, 'state' => AgentRunStatus::Succeeded->value, 'summary' => 'All on track.']]);

        expect($fixture['task']->fresh()->status_id)->toBe($statusId);
        expect(TaskComment::query()->where('task_id', $fixture['task']->id)->sole()->body)->toBe('All on track.');
        expect(Todo::query()->where('user_id', $fixture['user']->id)->exists())->toBeFalse();
    });

    it('answers in a chat when the routine delivers there', function (): void {
        $fixture = routineFixture();
        $channel = Conversation::factory()->channel($fixture['user'])->create(['title' => 'launch']);
        $fixture['routine']->update(['delivery' => ['kind' => 'channel', 'conversation' => $channel->public_id, 'task' => null]]);

        syncAgentRuntime($fixture);

        expect(routineRuns($fixture['routine'])->sole()->conversation_id)->toBe($channel->id);
    });

    it('gives the run the answer of the routine\'s last successful run', function (): void {
        $fixture = routineFixture();
        AiRun::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'agent_id' => $fixture['agent']->id,
            'requested_by' => $fixture['user']->id,
            'routine_id' => $fixture['routine']->id,
            'status' => AgentRunStatus::Succeeded,
            'summary' => 'Last week: shipped the login page.',
        ]);

        syncAgentRuntime($fixture);

        $run = routineRuns($fixture['routine'])->where('status', AgentRunStatus::Running)->sole();
        expect($run->prompt)->toContain('Last week: shipped the login page.');
    });

    it('tells the run what it may do, and what it may not', function (): void {
        $fixture = routineFixture(['container_id' => null]);
        $fixture['routine']->update([
            'container_id' => $fixture['container']->id,
            'permissions' => ['comment' => 'do_it', 'tasks' => 'ask_first', 'statuses' => 'off', 'chat' => 'off'],
        ]);

        syncAgentRuntime($fixture);

        $prompt = routineRuns($fixture['routine'])->sole()->prompt;
        expect($prompt)->toContain('You may comment on tasks in the scope (and, only when that happens straight away, ask Greptile to review their pull requests with request_greptile_review): it happens straight away.');
        expect($prompt)->toContain('You may create tasks and subtasks in the scope: it becomes an approval card');
        expect($prompt)->not->toContain('change the status');
        expect($prompt)->toContain('(id '.$fixture['container']->public_id.')');
    });

    it('gives the run its routine\'s grant: its scope and what it may do with each tool', function (): void {
        $fixture = routineFixture();
        $fixture['routine']->update([
            'container_id' => $fixture['container']->id,
            'permissions' => ['comment' => 'do_it', 'tasks' => 'ask_first', 'statuses' => 'off', 'chat' => 'off'],
        ]);

        $tools = syncAgentRuntime($fixture)->claims[0]->gateway->tools;

        $run = routineRuns($fixture['routine'])->sole();
        expect($run->scope_container_id)->toBe($fixture['container']->id);
        expect($run->toolMode(GatewayTool::AddTaskComment))->toBe(RoutinePermission::DoIt);
        expect($run->toolMode(GatewayTool::ProposeTasks))->toBe(RoutinePermission::AskFirst);
        expect($run->toolMode(GatewayTool::ChangeTaskStatus))->toBe(RoutinePermission::Off);
        expect($run->toolMode(GatewayTool::ScheduleFollowUp))->toBe(RoutinePermission::Off);
        expect($tools)->toContain(GatewayTool::AddTaskComment->value, GatewayTool::GetTask->value);
        expect($tools)->not->toContain(GatewayTool::ChangeTaskStatus->value, GatewayTool::ScheduleFollowUp->value);
    });

    it('never starts a deleted routine', function (): void {
        $fixture = routineFixture();
        $fixture['routine']->delete();

        expect(syncAgentRuntime($fixture)->claims)->toBe([]);
        expect(routineRuns($fixture['routine'])->exists())->toBeFalse();
    });
});
