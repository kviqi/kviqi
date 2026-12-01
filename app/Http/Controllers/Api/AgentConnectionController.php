<?php

namespace App\Http\Controllers\Api;

use App\Actions\AgentConnection\AddConnection;
use App\Actions\AgentConnection\Data\ConnectionData;
use App\Actions\AgentConnection\Data\ConnectionGrantData;
use App\Actions\AgentConnection\Data\SaveConnectionData;
use App\Actions\AgentConnection\Data\SetConnectionToolModeData;
use App\Actions\AgentConnection\DeleteConnection;
use App\Actions\AgentConnection\GrantConnection;
use App\Actions\AgentConnection\Helpers\FindConnectionGrantee;
use App\Actions\AgentConnection\ListConnections;
use App\Actions\AgentConnection\RefreshConnectionTools;
use App\Actions\AgentConnection\RevokeConnection;
use App\Actions\AgentConnection\SetConnectionToolMode;
use App\Actions\AgentConnection\ShowConnection;
use App\Actions\AgentConnection\UpdateConnection;
use App\Http\Controllers\Controller;
use App\Models\AiConnection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AgentConnectionController extends Controller
{
    public function __construct(
        private readonly ListConnections $listConnections,
        private readonly ShowConnection $showConnection,
        private readonly AddConnection $addConnection,
        private readonly UpdateConnection $updateConnection,
        private readonly DeleteConnection $deleteConnection,
        private readonly RefreshConnectionTools $refreshTools,
        private readonly SetConnectionToolMode $setToolMode,
        private readonly FindConnectionGrantee $findGrantee,
        private readonly GrantConnection $grantConnection,
        private readonly RevokeConnection $revokeConnection,
    ) {}

    /**
     * The stack's outside MCP connections. Their tokens are never shown.
     *
     * @return array<int, ConnectionData>
     */
    public function index(Request $request): array
    {
        Gate::authorize('manage-connections');

        return $this->listConnections->handle($request->user());
    }

    /** Connect an outside MCP server. */
    public function store(SaveConnectionData $data, Request $request): ConnectionData
    {
        Gate::authorize('manage-connections');

        return $this->showConnection->handle($this->addConnection->handle($request->user(), $data));
    }

    /** One connection. */
    public function show(AiConnection $connection): ConnectionData
    {
        Gate::authorize('manage-connections');

        return $this->showConnection->handle($connection);
    }

    /** Change a connection's name, address or token. */
    public function update(SaveConnectionData $data, AiConnection $connection): ConnectionData
    {
        Gate::authorize('manage-connections');

        return $this->showConnection->handle($this->updateConnection->handle($connection, $data));
    }

    /** Remove a connection. */
    public function destroy(AiConnection $connection): Response
    {
        Gate::authorize('manage-connections');

        $this->deleteConnection->handle($connection);

        return response()->noContent();
    }

    /** Read a connection's tools again. */
    public function refresh(AiConnection $connection): ConnectionData
    {
        Gate::authorize('manage-connections');

        return $this->showConnection->handle($this->refreshTools->handle($connection));
    }

    /** Set what agents may do with one of a connection's tools: off, ask first or do it. */
    public function updateTool(SetConnectionToolModeData $data, AiConnection $connection): ConnectionData
    {
        Gate::authorize('manage-connections');

        $this->setToolMode->handle($connection, $data);

        return $this->showConnection->handle($connection);
    }

    /** Grant a connection to an agent or a runtime. */
    public function grant(ConnectionGrantData $data, AiConnection $connection, Request $request): ConnectionData
    {
        Gate::authorize('manage-connections');

        $this->grantConnection->handle($request->user(), $connection, $this->findGrantee->handle($connection, $data));

        return $this->showConnection->handle($connection);
    }

    /** Take a connection away from an agent or a runtime. */
    public function revoke(ConnectionGrantData $data, AiConnection $connection): Response
    {
        $grantee = $this->findGrantee->handle($connection, $data);
        Gate::authorize('revoke-connection', [$connection, $grantee]);

        $this->revokeConnection->handle($connection, $grantee);

        return response()->noContent();
    }
}
