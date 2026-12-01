<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentConnection\GrantConnection as GrantConnectionAction;
use App\Actions\AgentConnection\Helpers\FindConnectionGrantee;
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

#[Name('grant_connection')]
#[Description('Let one agent, or every agent on a runtime, use a connection\'s tools that are on, from their next run. Agents without a grant can\'t see them. Stack admins only.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GrantConnection extends AgentConnectionTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [...$this->connectionArgumentSchema($schema), ...$this->granteeSchema($schema)];
    }

    public function handle(Request $request, FindConnectionGrantee $findGrantee, GrantConnectionAction $grantConnection, ShowConnection $showConnection): ResponseFactory
    {
        $connection = $this->requestedConnection($request);
        $this->authorize('manage-connections');
        $grantConnection->handle($this->person(), $connection, $findGrantee->handle($connection, $this->granteeData($request)));

        return Response::structured($showConnection->handle($connection)->toArray());
    }
}
