<?php

use App\Actions\AgentRun\CancelAgentRun;
use App\Actions\AgentRuntime\SyncRuntime;
use App\Enums\AgentRunStatus;
use App\Enums\GatewayTool;
use App\Mcp\Servers\AgentGatewayServer;
use App\Models\AiRun;
use App\Models\AiRunAttempt;
use App\Models\AiRuntime;
use App\Models\AiRunToken;
use App\Models\Stack;
use App\Models\User;
use Database\Factories\AiRunTokenFactory;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * A run token whose plain value is known. By default it is live, for an attempt of
 * a running run; `$state` can change the factory, such as to expire it.
 *
 * @param  (Closure(AiRunTokenFactory): AiRunTokenFactory)|null  $state
 * @return array{0: AiRunToken, 1: string}
 */
function gatewayRunToken(?Closure $state = null): array
{
    $token = Str::random(64);
    $factory = AiRunToken::factory()->withToken($token);

    return [($state === null ? $factory : $state($factory))->create(), $token];
}

/**
 * Send one JSON-RPC message to the tool gateway, as an MCP client does.
 *
 * @param  array<string, mixed>  $params
 */
function gatewayCall(?string $token, string $method, array $params = []): TestResponse
{
    $request = test()->withHeaders($token === null ? [] : ['Authorization' => "Bearer {$token}"]);

    return $request->postJson(AgentGatewayServer::PATH, [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => $method,
        'params' => $params,
    ]);
}

describe('tool gateway credentials', function (): void {
    it('lists every granted tool for a live run token', function (): void {
        [, $token] = gatewayRunToken();

        gatewayCall($token, 'tools/list')
            ->assertOk()
            ->assertJsonPath('result.tools.*.name', [
                'get_task',
                'list_subtasks',
                'list_task_comments',
                'get_container',
                'get_project',
                'read_project_chat',
                'search_workspace',
                'add_task_comment',
                'send_message',
                'read_conversation',
                'schedule_follow_up',
                'propose_subtasks',
                'propose_tasks',
                'change_task_status',
                'propose_task_changes',
            ]);
    });

    it('returns 401 without a token or with an unknown one', function (): void {
        gatewayCall(null, 'tools/list')->assertUnauthorized();
        gatewayCall('wrong', 'tools/list')->assertUnauthorized();
    });

    it('returns 401 for an expired token', function (): void {
        [, $token] = gatewayRunToken(fn (AiRunTokenFactory $factory) => $factory->expired());

        gatewayCall($token, 'tools/list')->assertUnauthorized();
    });

    it('returns 401 once the attempt has finished', function (): void {
        [, $token] = gatewayRunToken(fn (AiRunTokenFactory $factory) => $factory->forAttempt(AiRunAttempt::factory()->finished()->create()));

        gatewayCall($token, 'tools/list')->assertUnauthorized();
    });

    it('returns 401 once the run is cancelled', function (): void {
        [$runToken, $token] = gatewayRunToken();
        AiRun::query()->withoutGlobalScope('stack')->whereKey($runToken->attempt->run_id)->update(['status' => AgentRunStatus::Cancelled]);

        gatewayCall($token, 'tools/list')->assertUnauthorized();
    });

    it('returns 401 for a personal API token', function (): void {
        $token = User::factory()->create()->createToken('personal')->plainTextToken;

        gatewayCall($token, 'tools/list')->assertUnauthorized();
    });

    it('returns 401 for a runtime token', function (): void {
        $token = Str::random(64);
        AiRuntime::factory()->create(['token_hash' => hash('sha256', $token)]);

        gatewayCall($token, 'tools/list')->assertUnauthorized();
    });

    it('does not accept a run token on the general API', function (): void {
        [, $token] = gatewayRunToken();

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    });

    it('returns 401 for a fenced attempt while its run goes on', function (): void {
        [, $token] = gatewayRunToken(fn (AiRunTokenFactory $factory) => $factory->forAttempt(AiRunAttempt::factory()->finished(AgentRunStatus::Failed)->create()));

        gatewayCall($token, 'tools/list')->assertUnauthorized();
    });

    it('returns 401 for the manifest token once the claimed run is cancelled', function (): void {
        $fixture = runtimeSyncFixture();
        $token = app(SyncRuntime::class)->handle($fixture['runtime'], runtimeSyncData())->claims[0]->gateway->token;
        gatewayCall($token, 'tools/list')->assertOk();

        app(CancelAgentRun::class)->handle($fixture['run']);

        gatewayCall($token, 'tools/list')->assertUnauthorized();
    });

    it('returns 401 once the attempt\'s machine is revoked', function (): void {
        [$runToken, $token] = gatewayRunToken();
        AiRuntime::query()->withoutGlobalScope('stack')->whereKey($runToken->attempt->runtime_id)->update(['revoked_at' => now()]);

        gatewayCall($token, 'tools/list')->assertUnauthorized();
    });

    it('returns 401 when the agent user is a platform admin', function (): void {
        [$runToken, $token] = gatewayRunToken();
        $runToken->attempt->run->agent->user->forceFill(['is_admin' => true])->save();

        gatewayCall($token, 'tools/list')->assertUnauthorized();
    });

    it('returns 401 when the agent user is in another stack than the run', function (): void {
        [$runToken, $token] = gatewayRunToken();
        $runToken->attempt->run->agent->user->update(['stack_id' => Stack::factory()->create()->id]);

        gatewayCall($token, 'tools/list')->assertUnauthorized();
    });

    it('returns 401 once the agent is deleted', function (): void {
        [$runToken, $token] = gatewayRunToken();
        $runToken->attempt->run->agent->delete();

        gatewayCall($token, 'tools/list')->assertUnauthorized();
    });
});

describe('tool grants', function (): void {
    it('neither lists nor runs a tool the token does not grant', function (): void {
        [, $token] = gatewayRunToken(fn (AiRunTokenFactory $factory) => $factory->withTools([GatewayTool::GetTask]));

        gatewayCall($token, 'tools/list')->assertJsonPath('result.tools.*.name', ['get_task']);
        gatewayCall($token, 'tools/call', ['name' => 'add_task_comment', 'arguments' => ['task' => 'ANY', 'body' => 'Hi']])
            ->assertJsonPath('error.message', 'Tool [add_task_comment] not found.');
    });
});

describe('tool gateway rate limit', function (): void {
    it('counts calls per run token', function (): void {
        [, $busyToken] = gatewayRunToken();
        [, $quietToken] = gatewayRunToken();
        gatewayCall($busyToken, 'tools/list');

        $busy = gatewayCall($busyToken, 'tools/list');
        $quiet = gatewayCall($quietToken, 'tools/list');

        $busy->assertHeader('X-RateLimit-Limit', '120')->assertHeader('X-RateLimit-Remaining', '118');
        $quiet->assertHeader('X-RateLimit-Remaining', '119');
    });
});
