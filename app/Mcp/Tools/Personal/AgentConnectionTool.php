<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentConnection\Data\ConnectionGrantData;
use App\Models\AiConnection;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;

/**
 * A tool on the stack's outside MCP connections, which stack admins manage. Tokens are only
 * ever typed in the app.
 */
abstract class AgentConnectionTool extends AdminTool
{
    /**
     * The `connection` argument.
     *
     * @return array<string, mixed>
     */
    protected function connectionArgumentSchema(JsonSchema $schema): array
    {
        return ['connection' => $schema->string()->description('The connection id, from list_connections.')->required()];
    }

    /**
     * The `agent` or `runtime` a connection is granted to.
     *
     * @return array<string, mixed>
     */
    protected function granteeSchema(JsonSchema $schema): array
    {
        return [
            'agent' => $schema->string()->description('An agent id, from list_agents. Give this or runtime.'),
            'runtime' => $schema->string()->description('A runtime id, from list_runtimes: every agent running there. Give this or agent.'),
        ];
    }

    /**
     * The connection the `connection` argument names, in the person's stack.
     *
     * @throws AuthorizationException
     */
    protected function requestedConnection(Request $request): AiConnection
    {
        return $this->requested($request, AiConnection::class, 'connection');
    }

    /**
     * @throws ValidationException
     */
    protected function granteeData(Request $request): ConnectionGrantData
    {
        return ConnectionGrantData::validateAndCreate([
            'agent' => $request->get('agent'),
            'runtime' => $request->get('runtime'),
        ]);
    }
}
