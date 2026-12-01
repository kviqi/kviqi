<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentConnection\RefreshConnectionTools as RefreshConnectionToolsAction;
use App\Actions\AgentConnection\ShowConnection;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('refresh_connection_tools')]
#[Description('Read a connection\'s tools again, after its server added or changed some. Tools it still offers keep their mode; new read-only ones start on and the rest off. Stack admins only.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld]
class RefreshConnectionTools extends AgentConnectionTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->connectionArgumentSchema($schema);
    }

    public function handle(Request $request, RefreshConnectionToolsAction $refreshTools, ShowConnection $showConnection): ResponseFactory
    {
        $connection = $this->requestedConnection($request);
        $this->authorize('manage-connections');

        return Response::structured($showConnection->handle($refreshTools->handle($connection))->toArray());
    }
}
