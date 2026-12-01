<?php

use App\Actions\AgentConnection\AddConnection;
use App\Actions\AgentConnection\Data\ConnectionGrantData;
use App\Actions\AgentConnection\Data\SaveConnectionData;
use App\Actions\AgentConnection\Data\SetConnectionToolModeData;
use App\Actions\AgentConnection\GrantConnection;
use App\Actions\AgentConnection\Helpers\FindConnectionGrantee;
use App\Actions\AgentConnection\Helpers\McpConnectionClient;
use App\Actions\AgentConnection\RefreshConnectionTools;
use App\Actions\AgentConnection\RevokeConnection;
use App\Actions\AgentConnection\SetConnectionToolMode;
use App\Actions\AgentConnection\ShowConnection;
use App\Actions\AgentConnection\UpdateConnection;
use App\Enums\RoutinePermission;
use App\Models\AiAgent;
use App\Models\AiConnection;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

describe('AddConnection action', function (): void {
    it('saves the server with its tools: read-only ones as Do it, the rest as Ask first', function (): void {
        $fixture = connectionFixture();

        $connection = addShippingConnection($fixture);

        expect($connection->slug)->toBe('shipping_service')
            ->and($connection->fresh()->token)->toBe('ship-secret')
            ->and($connection->tools()->pluck('mode', 'gateway_name')->map->value->all())->toEqualCanonicalizing([
                'shipping_service__search_orders' => RoutinePermission::DoIt->value,
                'shipping_service__cancel_order' => RoutinePermission::AskFirst->value,
            ]);
    });

    it('never shows the token', function (): void {
        $fixture = connectionFixture();

        $data = app(ShowConnection::class)->handle(addShippingConnection($fixture));

        expect($data->has_token)->toBeTrue()
            ->and(json_encode($data->toArray()))->not->toContain('ship-secret')
            ->and(json_encode(AiConnection::query()->where('stack_id', $fixture['stack']->id)->sole()->toArray()))->not->toContain('ship-secret');
    });

    it('gives a second connection of the same name its own slug', function (): void {
        $fixture = connectionFixture();
        addShippingConnection($fixture);

        expect(addShippingConnection($fixture)->slug)->toBe('shipping_service_2');
    });

    it('refuses an address that is not HTTPS', function (): void {
        $fixture = connectionFixture();
        app()->forgetInstance(McpConnectionClient::class);

        expectValidationError(fn () => app(AddConnection::class)->handle($fixture['admin'], new SaveConnectionData('Local', 'http://shipping.example.com/mcp')), 'url');
    });

    it('refuses local and private addresses unless the install allows them', function (string $url): void {
        $fixture = connectionFixture();
        config(['services.mcp_connections.allow_private_addresses' => false]);
        app()->forgetInstance(McpConnectionClient::class);

        expectValidationError(fn () => app(AddConnection::class)->handle($fixture['admin'], new SaveConnectionData('Inside', $url)), 'url');
        expect(AiConnection::query()->where('stack_id', $fixture['stack']->id)->count())->toBe(0);
    })->with(['https://127.0.0.1/mcp', 'https://10.0.0.5/mcp', 'https://[::1]/mcp', 'https://169.254.169.254/latest']);

    it('is not kept when the server cannot be read', function (): void {
        $fixture = connectionFixture();
        $fixture['server']->listFailure = new RuntimeException('401 Unauthorized');

        expectValidationError(fn () => addShippingConnection($fixture), 'url');
        expect(AiConnection::query()->where('stack_id', $fixture['stack']->id)->count())->toBe(0);
    });

    it('validates its input', function (): void {
        expectValidationError(fn () => SaveConnectionData::validateAndCreate(['name' => '', 'url' => 'not a url']), 'url');
    });
});

describe('UpdateConnection action', function (): void {
    it('keeps the token when none is given, and removes it when asked', function (): void {
        $fixture = connectionFixture();
        $connection = addShippingConnection($fixture);

        app(UpdateConnection::class)->handle($connection, new SaveConnectionData('Shipping', 'https://shipping.example.com/v2'));
        expect($connection->fresh()->token)->toBe('ship-secret')
            ->and($fixture['server']->calls)->toBe([]);

        app(UpdateConnection::class)->handle($connection, new SaveConnectionData('Shipping', 'https://shipping.example.com/v2', clear_token: true));
        expect($connection->fresh()->token)->toBeNull()
            ->and($connection->fresh()->slug)->toBe('shipping_service');
    });
});

describe('RefreshConnectionTools action', function (): void {
    it('keeps the modes of tools still offered, adds new ones and drops gone ones', function (): void {
        $fixture = connectionFixture();
        $connection = addShippingConnection($fixture);
        app(SetConnectionToolMode::class)->handle($connection, new SetConnectionToolModeData('cancel_order', RoutinePermission::DoIt));
        $fixture['server']->tools = ['cancel_order' => false, 'track_parcel' => true];

        app(RefreshConnectionTools::class)->handle($connection);

        expect($connection->tools()->pluck('mode', 'name')->map->value->all())->toEqualCanonicalizing([
            'cancel_order' => RoutinePermission::DoIt->value,
            'track_parcel' => RoutinePermission::DoIt->value,
        ])->and($connection->fresh()->refresh_error)->toBeNull();
    });

    it('keeps the tools and says why when the server cannot be read', function (): void {
        $fixture = connectionFixture();
        $connection = addShippingConnection($fixture);
        $fixture['server']->listFailure = new RuntimeException('Server is down');

        app(RefreshConnectionTools::class)->handle($connection);

        expect($connection->tools()->count())->toBe(2)
            ->and($connection->fresh()->refresh_error)->toBe('Server is down');
    });

    it('names every tool so each agent tool accepts it, cut to fit and unique', function (): void {
        $fixture = connectionFixture();
        $long = str_repeat('Look-Up ', 12);
        $fixture['server']->tools = [$long.'A' => true, $long.'B' => true, 'Find Order!' => true];

        $names = addShippingConnection($fixture)->tools()->pluck('gateway_name');

        expect($names)->toContain('shipping_service__find_order')
            ->and($names->unique())->toHaveCount(3)
            ->and($names->every(fn (string $name): bool => preg_match('/^[a-z0-9_]{1,52}$/', $name) === 1))->toBeTrue();
    });
});

describe('SetConnectionToolMode action', function (): void {
    it('turns a tool on', function (): void {
        $fixture = connectionFixture();
        $connection = addShippingConnection($fixture);

        app(SetConnectionToolMode::class)->handle($connection, new SetConnectionToolModeData('cancel_order', RoutinePermission::DoIt));

        expect($connection->tools()->where('name', 'cancel_order')->sole()->mode)->toBe(RoutinePermission::DoIt);
    });

    it('refuses a tool the connection lacks', function (): void {
        $fixture = connectionFixture();
        $connection = addShippingConnection($fixture);

        expectValidationError(fn () => app(SetConnectionToolMode::class)->handle($connection, new SetConnectionToolModeData('drop_tables', RoutinePermission::DoIt)), 'tool');
    });
});

describe('GrantConnection and RevokeConnection actions', function (): void {
    it('grants a connection to an agent and to a runtime once each, and revokes each', function (): void {
        $fixture = connectionFixture();
        $connection = addShippingConnection($fixture);
        $runtime = $fixture['agent']->runtime;

        foreach ([$fixture['agent'], $fixture['agent'], $runtime] as $grantee) {
            app(GrantConnection::class)->handle($fixture['admin'], $connection, $grantee);
        }

        expect(app(ShowConnection::class)->handle($connection))
            ->agents->toHaveCount(1)
            ->runtimes->toHaveCount(1);

        app(RevokeConnection::class)->handle($connection, $fixture['agent']);
        expect($connection->grants()->pluck('runtime_id')->all())->toBe([$runtime->id]);

        app(RevokeConnection::class)->handle($connection, $runtime);
        expect($connection->grants()->count())->toBe(0);
    });

    it('finds grantees only in the connection\'s stack', function (): void {
        $fixture = connectionFixture();
        $connection = addShippingConnection($fixture);
        $elsewhere = AiAgent::factory()->ownedBy(User::factory()->create())->create();

        expectValidationError(fn () => app(FindConnectionGrantee::class)->handle($connection, new ConnectionGrantData(agent: $elsewhere->public_id)), 'agent');
        expectValidationError(fn () => app(FindConnectionGrantee::class)->handle($connection, new ConnectionGrantData(runtime: $elsewhere->runtime->public_id)), 'runtime');
        expectValidationError(fn () => ConnectionGrantData::validateAndCreate(['agent' => 'a', 'runtime' => 'b']), 'agent');
    });

    it('lets a stack admin, or the agent\'s owner, revoke', function (): void {
        $fixture = connectionFixture();
        $connection = addShippingConnection($fixture);
        $someoneElse = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        expect(Gate::forUser($fixture['owner'])->allows('revoke-connection', [$connection, $fixture['agent']]))->toBeTrue()
            ->and(Gate::forUser($fixture['owner'])->allows('revoke-connection', [$connection, $fixture['agent']->runtime]))->toBeFalse()
            ->and(Gate::forUser($someoneElse)->allows('revoke-connection', [$connection, $fixture['agent']]))->toBeFalse()
            ->and(Gate::forUser($fixture['admin'])->allows('revoke-connection', [$connection, $fixture['agent']->runtime]))->toBeTrue()
            ->and(Gate::forUser($fixture['owner'])->allows('manage-connections'))->toBeFalse();
    });
});
