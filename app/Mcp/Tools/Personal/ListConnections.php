<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentConnection\Data\ConnectionData;
use App\Actions\AgentConnection\ListConnections as ListConnectionsAction;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_connections')]
#[Description('The outside MCP servers connected to the workspace: each one\'s tools with what agents may do with them (off, ask_first or do_it), and the agents and runtimes it is granted to. Tokens are never shown. Stack admins only.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListConnections extends AgentConnectionTool
{
    public function handle(ListConnectionsAction $listConnections): ResponseFactory
    {
        $this->authorize('manage-connections');

        return Response::structured(['connections' => array_map(fn (ConnectionData $connection): array => $connection->toArray(), $listConnections->handle($this->person()))]);
    }
}
