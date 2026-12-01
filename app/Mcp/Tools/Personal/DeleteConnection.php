<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentConnection\DeleteConnection as DeleteConnectionAction;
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

#[Name('delete_connection')]
#[Description('Remove a connection with its token, tools and grants. Agents lose its tools at once. Stack admins only. '.self::CONFIRM_FIRST_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class DeleteConnection extends AgentConnectionTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->connectionArgumentSchema($schema);
    }

    public function handle(Request $request, DeleteConnectionAction $deleteConnection): ResponseFactory
    {
        $connection = $this->requestedConnection($request);
        $this->authorize('manage-connections');
        $deleteConnection->handle($connection);

        return Response::structured(['deleted' => $connection->public_id]);
    }
}
