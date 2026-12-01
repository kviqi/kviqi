<?php

use App\Actions\AgentGateway\IssueRunToken;
use App\Enums\RoutinePermission;
use App\Mcp\Servers\AgentGatewayServer;
use App\Mcp\Tools\ConnectionTool;
use App\Models\AiAgent;
use App\Models\AiConnection;
use App\Models\AiConnectionGrant;
use App\Models\AiConnectionTool;
use Laravel\Mcp\Client\Schema\ToolResult;

/**
 * A gateway run, and a shipping connection in its stack with a read-only tool that is on and a
 * writing tool that is off. Nothing is granted yet.
 *
 * @return array<string, mixed>
 */
function connectionGatewayFixture(ToolResult|Throwable|null $answer = null): array
{
    $fixture = agentGatewayFixture();
    $fixture['server'] = fakeMcpConnectionServer(answer: $answer);
    config(['services.mcp_connections.allow_private_addresses' => true]);
    $fixture['connection'] = AiConnection::factory()->create(['stack_id' => $fixture['stack']->id, 'slug' => 'shipping', 'name' => 'Shipping', 'token' => 'ship-secret']);
    $fixture['search'] = AiConnectionTool::factory()->create(['connection_id' => $fixture['connection']->id, 'name' => 'search_orders']);
    $fixture['cancel'] = AiConnectionTool::factory()->writing()->create(['connection_id' => $fixture['connection']->id, 'name' => 'cancel_order']);

    return $fixture;
}

/**
 * Grant the fixture's connection, and give its run a token issued now, as a runtime's claim does.
 *
 * @param  array<string, mixed>  $fixture
 * @param  array<string, int>  $grant  `agent_id` or `runtime_id`
 */
function grantAndIssue(array $fixture, array $grant): void
{
    AiConnectionGrant::query()->create(['connection_id' => $fixture['connection']->id, ...$grant]);
    $fixture['token']->update(['tools' => app(IssueRunToken::class)->handle($fixture['token']->attempt, $fixture['run'])->tools]);
    actForGatewayRun($fixture);
}

/**
 * @return list<string>
 */
function gatewayToolNames(): array
{
    $list = AgentGatewayServer::tools();

    return array_column((fn (): array => $this->items)->call($list), 'name');
}

/**
 * @param  array<string, mixed>  $fixture
 */
function connectionTool(array $fixture, string $tool): ConnectionTool
{
    return new ConnectionTool($fixture[$tool]->setRelation('connection', $fixture['connection']));
}

describe('IssueRunToken with connections', function (): void {
    it('grants the tools that are on of connections granted to the agent or its runtime', function (Closure $grantOn): void {
        $fixture = connectionGatewayFixture();

        grantAndIssue($fixture, $grantOn($fixture));

        expect($fixture['token']->fresh()->tools)->toContain('shipping__search_orders')
            ->not->toContain('shipping__cancel_order')
            ->toContain('get_task');
    })->with([
        'agent' => fn (array $fixture): array => ['agent_id' => $fixture['agent']->id],
        'runtime' => fn (array $fixture): array => ['runtime_id' => $fixture['token']->attempt->runtime_id],
    ]);

    it('grants none to another agent, another runtime, or from another stack', function (): void {
        $fixture = connectionGatewayFixture();
        $otherAgent = AiAgent::factory()->ownedBy($fixture['owner'])->create();
        $elsewhere = AiConnection::factory()->create(['slug' => 'elsewhere']);
        AiConnectionTool::factory()->create(['connection_id' => $elsewhere->id, 'name' => 'peek']);
        AiConnectionGrant::query()->create(['connection_id' => $elsewhere->id, 'agent_id' => $fixture['agent']->id]);

        AiConnectionGrant::query()->create(['connection_id' => $fixture['connection']->id, 'agent_id' => $otherAgent->id]);
        AiConnectionGrant::query()->create(['connection_id' => $fixture['connection']->id, 'runtime_id' => $otherAgent->runtime_id]);

        $tools = app(IssueRunToken::class)->handle($fixture['token']->attempt, $fixture['run'])->tools;

        expect($tools)->not->toContain('shipping__search_orders')->not->toContain('elsewhere__peek');
    });
});

describe('Connection tools on the agent gateway', function (): void {
    it('lists and calls a granted tool with the connection\'s token, which the run never sees', function (): void {
        $fixture = connectionGatewayFixture();
        grantAndIssue($fixture, ['agent_id' => $fixture['agent']->id]);

        expect(gatewayToolNames())->toContain('shipping__search_orders')->not->toContain('shipping__cancel_order');

        AgentGatewayServer::tool(connectionTool($fixture, 'search'), ['id' => 'A-1'])
            ->assertOk()
            ->assertSee('Answer from search_orders');

        expect($fixture['server']->calls)->toBe([[
            'url' => $fixture['connection']->url,
            'token' => 'ship-secret',
            'tool' => 'search_orders',
            'arguments' => ['id' => 'A-1'],
        ]]);
    });

    it('describes the tool with its own schema and marks its results as outside information', function (): void {
        $fixture = connectionGatewayFixture();

        $tool = connectionTool($fixture, 'search')->toArray();

        expect($tool['name'])->toBe('shipping__search_orders')
            ->and($tool['inputSchema']['properties'])->toEqual((object) ['query' => ['type' => 'string']])
            ->and($tool['description'])->toContain('From Shipping, an outside service')
            ->and($tool['annotations']['readOnlyHint'])->toBeTrue();
    });

    it('hides the connection\'s tools from a run without a grant', function (): void {
        $fixture = connectionGatewayFixture();
        $fixture['token']->update(['tools' => [...$fixture['token']->tools, 'shipping__search_orders']]);
        actForGatewayRun($fixture);

        expect(gatewayToolNames())->not->toContain('shipping__search_orders');
        AgentGatewayServer::tool(connectionTool($fixture, 'search'))->assertHasErrors();
        expect($fixture['server']->calls)->toBe([]);
    });

    it('drops a tool revoked or turned off during the run from its next call', function (Closure $takeAway): void {
        $fixture = connectionGatewayFixture();
        grantAndIssue($fixture, ['agent_id' => $fixture['agent']->id]);

        $takeAway($fixture);

        expect(gatewayToolNames())->not->toContain('shipping__search_orders');
        AgentGatewayServer::tool(connectionTool($fixture, 'search'))->assertHasErrors();
        expect($fixture['server']->calls)->toBe([]);
    })->with([
        'revoked' => fn (array $fixture) => $fixture['connection']->grants()->delete(),
        'turned off' => fn (array $fixture) => $fixture['search']->update(['mode' => RoutinePermission::Off]),
        'removed' => fn (array $fixture) => $fixture['connection']->delete(),
    ]);

    it('does not add a tool granted after the run started', function (): void {
        $fixture = connectionGatewayFixture();
        grantAndIssue($fixture, ['agent_id' => $fixture['agent']->id]);
        $fixture['cancel']->update(['mode' => RoutinePermission::DoIt]);

        expect(gatewayToolNames())->not->toContain('shipping__cancel_order');
    });

    it('passes on the server\'s errors and failures as tool errors', function (ToolResult|Throwable $answer, string $error): void {
        $fixture = connectionGatewayFixture($answer);
        grantAndIssue($fixture, ['agent_id' => $fixture['agent']->id]);

        AgentGatewayServer::tool(connectionTool($fixture, 'search'))->assertHasErrors([$error]);
    })->with([
        'an error result' => fn () => [ToolResult::from(['content' => [['type' => 'text', 'text' => 'No such order']], 'isError' => true]), 'No such order'],
        'no answer' => fn () => [new RuntimeException('Connection timed out'), "Shipping couldn't be reached: Connection timed out"],
    ]);
});
