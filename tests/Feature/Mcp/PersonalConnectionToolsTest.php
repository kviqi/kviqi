<?php

use App\Enums\RoutinePermission;
use App\Mcp\Access\ToolAccess;
use App\Mcp\Servers\PersonalServer;
use App\Mcp\Tools\Personal\AddConnection;
use App\Mcp\Tools\Personal\DeleteConnection;
use App\Mcp\Tools\Personal\GrantConnection;
use App\Mcp\Tools\Personal\ListConnections;
use App\Mcp\Tools\Personal\RefreshConnectionTools;
use App\Mcp\Tools\Personal\RevokeConnection;
use App\Mcp\Tools\Personal\SetConnectionToolMode;
use App\Models\AiAgent;
use App\Models\AiConnection;
use App\Models\User;

/**
 * A stack admin, a member with his own agent, and an outside server kviqi can reach.
 *
 * @return array<string, mixed>
 */
function personalConnectionFixture(): array
{
    $fixture = taskFixture();
    $fixture['admin'] = User::factory()->stackAdmin()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['member'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);
    $fixture['agent'] = AiAgent::factory()->ownedBy($fixture['member'])->create();
    $fixture['server'] = fakeMcpConnectionServer();
    config(['services.mcp_connections.allow_private_addresses' => true]);

    return $fixture;
}

describe('connection tools on the personal MCP', function (): void {
    it('lets a stack admin add a connection, set a tool, and grant and revoke it', function (): void {
        $fixture = personalConnectionFixture();
        $admin = fn () => PersonalServer::actingAs($fixture['admin']);

        $admin()->tool(AddConnection::class, ['name' => 'Shipping', 'url' => 'https://shipping.example.com/mcp'])
            ->assertOk()
            ->assertSee('shipping__search_orders');
        $connection = AiConnection::query()->where('stack_id', $fixture['stack']->id)->sole();
        $target = ['connection' => $connection->public_id];

        $admin()->tool(SetConnectionToolMode::class, [...$target, 'tool' => 'cancel_order', 'mode' => 'do_it'])->assertOk();
        $admin()->tool(RefreshConnectionTools::class, $target)->assertOk();
        expect($connection->tools()->where('name', 'cancel_order')->sole()->mode)->toBe(RoutinePermission::DoIt);

        $admin()->tool(GrantConnection::class, [...$target, 'agent' => $fixture['agent']->public_id])->assertOk()->assertSee($fixture['agent']->name);
        $admin()->tool(GrantConnection::class, [...$target, 'runtime' => $fixture['agent']->runtime->public_id])->assertOk();
        $admin()->tool(ListConnections::class)->assertOk()->assertSee($fixture['agent']->runtime->name);

        $admin()->tool(RevokeConnection::class, [...$target, 'runtime' => $fixture['agent']->runtime->public_id])->assertOk();
        expect($connection->grants()->pluck('agent_id')->all())->toBe([$fixture['agent']->id]);

        $admin()->tool(DeleteConnection::class, $target)->assertOk();
        expect($connection->fresh())->toBeNull();
    });

    it('never takes or shows a token', function (): void {
        $fixture = personalConnectionFixture();
        AiConnection::factory()->create(['stack_id' => $fixture['stack']->id, 'token' => 'ship-secret']);

        PersonalServer::actingAs($fixture['admin'])->tool(ListConnections::class)->assertOk()->assertDontSee('ship-secret');
        expect(array_keys((new AddConnection(app(ToolAccess::class)))->toArray()['inputSchema']['properties']))->toBe(['name', 'url', 'oauth']);
    });

    it('lets a member only revoke a connection from their own agent', function (): void {
        $fixture = personalConnectionFixture();
        $connection = AiConnection::factory()->create(['stack_id' => $fixture['stack']->id]);
        $connection->grants()->create(['agent_id' => $fixture['agent']->id]);
        $connection->grants()->create(['runtime_id' => $fixture['agent']->runtime_id]);
        $member = fn () => PersonalServer::actingAs($fixture['member']);

        $member()->tool(ListConnections::class)->assertNotRegistered();
        $member()->tool(GrantConnection::class, ['connection' => $connection->public_id, 'agent' => $fixture['agent']->public_id])->assertNotRegistered();
        $member()->tool(RevokeConnection::class, ['connection' => $connection->public_id, 'runtime' => $fixture['agent']->runtime->public_id])->assertHasErrors();
        $member()->tool(RevokeConnection::class, ['connection' => $connection->public_id, 'agent' => $fixture['agent']->public_id])->assertOk();

        expect($connection->grants()->pluck('runtime_id')->all())->toBe([$fixture['agent']->runtime_id]);
    });

    it('does not reach a connection in another stack', function (): void {
        $fixture = personalConnectionFixture();
        $elsewhere = AiConnection::factory()->create();

        PersonalServer::actingAs($fixture['admin'])
            ->tool(DeleteConnection::class, ['connection' => $elsewhere->public_id])
            ->assertHasErrors();
        expect($elsewhere->fresh())->not->toBeNull();
    });
});
