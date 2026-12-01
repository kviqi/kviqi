<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentConnection\AddConnection as AddConnectionAction;
use App\Actions\AgentConnection\Data\SaveConnectionData;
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

#[Name('add_connection')]
#[Description('Connect an outside MCP server, by its HTTPS address, so agents it is granted to can use its tools. A server that needs a token is added in the app, under Stack settings → Connections: tokens are never sent through chat. With oauth true it is saved for signing in with OAuth, which a stack admin then does from the app; its tools are read once they have. Its read-only tools start as do_it and the rest as ask_first. Stack admins only.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld]
class AddConnection extends AgentConnectionTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('What it is called, such as "Shipping".')->required(),
            'url' => $schema->string()->description('The server\'s MCP address, starting with https://.')->required(),
            'oauth' => $schema->boolean()->description('True when the server signs in with OAuth instead of a token.'),
        ];
    }

    public function handle(Request $request, AddConnectionAction $addConnection, ShowConnection $showConnection): ResponseFactory
    {
        $this->authorize('manage-connections');
        $data = SaveConnectionData::validateAndCreate(['name' => $request->get('name'), 'url' => $request->get('url'), 'oauth' => (bool) $request->get('oauth', false)]);

        return Response::structured($showConnection->handle($addConnection->handle($this->person(), $data))->toArray());
    }
}
