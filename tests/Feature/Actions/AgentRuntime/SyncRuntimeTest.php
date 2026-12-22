<?php

use App\Actions\AgentRun\CancelAgentRun;
use App\Actions\AgentRuntime\Data\RuntimeSyncData;
use App\Actions\AgentRuntime\Helpers\RuntimeAttention;
use App\Actions\AgentRuntime\SyncRuntime;
use App\Enums\AgentRunStatus;
use App\Events\StackWorkspaceChanged;
use App\Models\AiRun;
use App\Models\AiRunEvent;
use App\Models\AiRuntime;
use App\Models\AiRunToken;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Event;

describe('SyncRuntime action', function (): void {
    it('rejects another protocol version', function (): void {
        $fixture = runtimeSyncFixture();

        expectValidationError(
            fn () => app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData(['protocol' => 999])),
            'protocol',
        );
    });

    it('records that the runtime was seen', function (): void {
        $fixture = runtimeSyncFixture();

        app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData(['capacity' => 0]));

        expect($fixture['runtime']->fresh()->last_seen_at)->not->toBeNull();
        expect($fixture['runtime']->fresh()->daemon_version)->toBe('0.1.0');
    });

    it('keeps where each tool gets its model, even one it does not know yet, and refuses a malformed one', function (): void {
        $fixture = runtimeSyncFixture();
        $tools = [
            ['id' => 'claude', 'version' => '2.1.0', 'provider' => 'vertex'],
            ['id' => 'claude', 'version' => '2.1.0', 'provider' => 'some-future-api'],
            ['id' => 'gemini', 'version' => '0.68.0'],
        ];

        app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData(['capacity' => 0, 'capabilities' => ['tools' => $tools]]));

        expect($fixture['runtime']->fresh()->tools())->toBe($tools);
        $payload = [...runtimeSyncData()->toArray(), 'capabilities' => ['tools' => [['id' => 'claude', 'provider' => 'Some <b>where</b>']]]];
        expectValidationError(fn () => RuntimeSyncData::validateAndCreate($payload), 'capabilities.tools.0.provider');
    });

    it('checks in every few seconds while its owner is using kviqi, and every 30 once they stop', function (): void {
        $fixture = runtimeSyncFixture();
        $sync = fn () => app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData(['capacity' => 0]))->poll_after_seconds;

        expect($sync())->toBe(30);

        app(RuntimeAttention::class)->mark($fixture['owner']);
        expect($sync())->toBe(3);

        $this->travel(RuntimeAttention::ATTENTIVE_FOR_SECONDS + 1)->seconds();
        expect($sync())->toBe(30);
    });

    it('checks in often for anyone in the stack on a shared runtime, but only for its owner on a personal one', function (): void {
        $fixture = runtimeSyncFixture();
        $colleague = User::factory()->create(['stack_id' => $fixture['stack']->id]);
        $sync = fn () => app(SyncRuntime::class)->handle($fixture['runtime']->fresh(), runtimeSyncData(['capacity' => 0]))->poll_after_seconds;

        app(RuntimeAttention::class)->mark($colleague);
        expect($sync())->toBe(30);

        $fixture['runtime']->update(['is_shared' => true]);
        expect($sync())->toBe(3);
    });

    it('claims a run waiting for it and returns a manifest', function (): void {
        $fixture = runtimeSyncFixture();

        $result = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData());

        expect($result->claims)->toHaveCount(1);
        expect($result->claims[0]->run)->toBe($fixture['run']->public_id);
        expect($result->claims[0]->prompt)->toBe('Do the work');
        expect($fixture['run']->fresh()->status)->toBe(AgentRunStatus::Running);
        expect($fixture['run']->fresh()->runtime_id)->toBe($fixture['runtime']->id);
    });

    it('gives a claimed run a gateway token that is stored only as its hash', function (): void {
        $fixture = runtimeSyncFixture();

        $gateway = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData())->claims[0]->gateway;

        expect($gateway->path)->toBe('/mcp/agents');
        expect($gateway->tools)->toBe(['list_containers', 'list_tasks', 'list_tags', 'get_task', 'list_subtasks', 'list_task_comments', 'get_container', 'get_project', 'read_project_chat', 'search_workspace', 'add_task_comment', 'send_message', 'read_conversation', 'schedule_follow_up', 'propose_subtasks', 'propose_tasks', 'change_task_status', 'propose_task_changes', 'list_project_files', 'get_project_file', 'search_project_files', 'read_project_file', 'save_project_file', 'request_greptile_review']);
        $stored = AiRunToken::query()->whereRelation('attempt', 'run_id', $fixture['run']->id)->sole();
        expect($stored->token_hash)->toBe(hash('sha256', $gateway->token));
        expect($stored->tools)->toBe($gateway->tools);
    });

    it('claims a run of an unknown agent kind with no gateway tools', function (): void {
        $fixture = runtimeSyncFixture();
        $fixture['run']->update(['agent_snapshot' => [...$fixture['run']->agent_snapshot, 'kind' => 'retired-kind']]);

        $gateway = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData())->claims[0]->gateway;

        expect($gateway->tools)->toBe([]);
    });

    it('does not claim runs waiting for another machine', function (): void {
        $fixture = runtimeSyncFixture();
        $otherMachine = AiRuntime::factory()->create(['stack_id' => $fixture['stack']->id, 'owner_user_id' => $fixture['owner']->id]);

        $result = app(SyncRuntime::class)->handle($otherMachine, runtimeSyncData());

        expect($result->claims)->toBe([]);
        expect($fixture['run']->fresh()->status)->toBe(AgentRunStatus::Queued);
    });

    it('fails a run it forgot about after a restart and frees the slot', function (): void {
        $fixture = runtimeSyncFixture();
        app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData());
        $next = AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'runtime_id' => $fixture['runtime']->id]);

        $result = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData(['fresh_start' => true]));

        expect($fixture['run']->fresh()->status)->toBe(AgentRunStatus::Failed);
        expect($fixture['run']->fresh()->error_code)->toBe('runtime_restarted');
        expect($result->claims[0]->run)->toBe($next->public_id);
    });

    it('keeps a run going when a sync is not a restart', function (): void {
        $fixture = runtimeSyncFixture();
        app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData());

        app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData(['capacity' => 0]));

        expect($fixture['run']->fresh()->status)->toBe(AgentRunStatus::Running);
    });

    it('does not claim more than its free capacity', function (): void {
        $fixture = runtimeSyncFixture();
        AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'runtime_id' => $fixture['runtime']->id]);

        $first = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData());
        $second = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData());

        expect($first->claims)->toHaveCount(1);
        expect($second->claims)->toBe([]);
    });

    it('stores resent events only once', function (): void {
        $fixture = runtimeSyncFixture();
        $attempt = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData())->claims[0]->attempt;
        $report = ['attempts' => [[
            'attempt' => $attempt,
            'events' => [
                ['seq' => 1, 'type' => 'run.started', 'payload' => []],
                ['seq' => 2, 'type' => 'progress.updated', 'payload' => ['percent' => 50]],
            ],
        ]]];

        app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData($report));
        $result = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData($report));

        expect($result->attempts[0]->acknowledged_seq)->toBe(2);
        expect(AiRunEvent::where('run_id', $fixture['run']->id)->count())->toBe(2);
    });

    it('replaces an oversized event payload', function (): void {
        $fixture = runtimeSyncFixture();
        $attempt = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData())->claims[0]->attempt;

        app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData(['attempts' => [[
            'attempt' => $attempt,
            'events' => [['seq' => 1, 'type' => 'log', 'payload' => ['text' => str_repeat('x', 70000)]]],
        ]]]));

        expect(AiRunEvent::where('run_id', $fixture['run']->id)->firstOrFail()->payload)->toBe(['truncated' => true]);
    });

    it('finishes a run and keeps its result', function (): void {
        $fixture = runtimeSyncFixture();
        $attempt = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData())->claims[0]->attempt;

        app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData(['attempts' => [[
            'attempt' => $attempt,
            'state' => 'succeeded',
            'summary' => 'All done',
            'usage' => ['total_cost_usd' => 0.01],
        ]]]));

        expect($fixture['run']->fresh()->status)->toBe(AgentRunStatus::Succeeded);
        expect($fixture['run']->fresh()->summary)->toBe('All done');
        expect($fixture['run']->fresh()->usage)->toBe(['total_cost_usd' => 0.01]);
    });

    it('frees capacity when an attempt finishes', function (): void {
        $fixture = runtimeSyncFixture();
        $next = AiRun::factory()->create(['stack_id' => $fixture['stack']->id, 'runtime_id' => $fixture['runtime']->id]);
        $attempt = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData())->claims[0]->attempt;

        $result = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData(['attempts' => [[
            'attempt' => $attempt,
            'state' => 'failed',
            'error_code' => 'boom',
        ]]]));

        expect($result->claims[0]->run)->toBe($next->public_id);
    });

    it('tells a daemon to stop after a cancel and ignores its late result', function (): void {
        $fixture = runtimeSyncFixture();
        $attempt = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData())->claims[0]->attempt;

        app(CancelAgentRun::class)->handle($fixture['run']);

        $result = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData(['attempts' => [[
            'attempt' => $attempt,
            'state' => 'succeeded',
            'events' => [['seq' => 1, 'type' => 'late', 'payload' => []]],
        ]]]));

        expect($result->attempts[0]->fenced)->toBeTrue();
        expect($fixture['run']->fresh()->status)->toBe(AgentRunStatus::Cancelled);
        expect(AiRunEvent::where('run_id', $fixture['run']->id)->count())->toBe(0);
    });

    it('tells the stack the run\'s task and agent on each report, and the agent only when it starts or ends', function (): void {
        $fixture = runtimeSyncFixture();
        $task = Task::factory()->create();
        $fixture['run']->update(['task_id' => $task->id]);
        $agentPublicId = $fixture['run']->agent->public_id;
        $runHint = fn (StackWorkspaceChanged $event): bool => $event->broadcastWith() === [
            'task_public_id' => $task->public_id,
            'agent_public_id' => $agentPublicId,
            'subject' => 'agent_run',
            'public_id' => $fixture['run']->public_id,
        ];
        $agentHint = fn (StackWorkspaceChanged $event): bool => $event->broadcastWith() === [
            'agent_public_id' => $agentPublicId,
            'subject' => 'agent_working',
            'public_id' => $agentPublicId,
        ];
        Event::fake([StackWorkspaceChanged::class]);

        $attempt = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData())->claims[0]->attempt;

        Event::assertDispatchedTimes(StackWorkspaceChanged::class, 2);
        Event::assertDispatched(StackWorkspaceChanged::class, $runHint);
        Event::assertDispatched(StackWorkspaceChanged::class, $agentHint);

        Event::fake([StackWorkspaceChanged::class]);
        app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData(['attempts' => [[
            'attempt' => $attempt,
            'events' => [['seq' => 1, 'type' => 'progress.updated', 'payload' => ['percent' => 10]]],
        ]]]));

        Event::assertDispatchedTimes(StackWorkspaceChanged::class, 1);
        Event::assertDispatched(StackWorkspaceChanged::class, $runHint);

        Event::fake([StackWorkspaceChanged::class]);
        app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData(['attempts' => [[
            'attempt' => $attempt,
            'state' => 'failed',
        ]]]));

        Event::assertDispatched(StackWorkspaceChanged::class, $runHint);
        Event::assertDispatched(StackWorkspaceChanged::class, $agentHint);
    });

    it('fences an attempt that belongs to another runtime', function (): void {
        $fixture = runtimeSyncFixture();
        $attempt = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData())->claims[0]->attempt;
        $other = AiRuntime::factory()->create(['stack_id' => $fixture['stack']->id]);

        $result = app(SyncRuntime::class)->handle($other, runtimeSyncData(['attempts' => [[
            'attempt' => $attempt,
            'state' => 'failed',
        ]]]));

        expect($result->attempts[0]->fenced)->toBeTrue();
        expect($fixture['run']->fresh()->status)->toBe(AgentRunStatus::Running);
    });
});
