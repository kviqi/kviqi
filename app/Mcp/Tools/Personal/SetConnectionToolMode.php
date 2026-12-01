<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentConnection\Data\SetConnectionToolModeData;
use App\Actions\AgentConnection\SetConnectionToolMode as SetConnectionToolModeAction;
use App\Actions\AgentConnection\ShowConnection;
use App\Enums\RoutinePermission;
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

#[Name('set_connection_tool_mode')]
#[Description('Turn one of a connection\'s tools on (do_it) or off for every agent it is granted to. Stack admins only.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class SetConnectionToolMode extends AgentConnectionTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->connectionArgumentSchema($schema),
            'tool' => $schema->string()->description('The tool\'s name on its server, from list_connections.')->required(),
            'mode' => $schema->string()->enum(array_column(RoutinePermission::cases(), 'value'))->description('off, ask_first (each call waits for the person the run works for to approve it) or do_it.')->required(),
        ];
    }

    public function handle(Request $request, SetConnectionToolModeAction $setToolMode, ShowConnection $showConnection): ResponseFactory
    {
        $connection = $this->requestedConnection($request);
        $this->authorize('manage-connections');
        $setToolMode->handle($connection, SetConnectionToolModeData::validateAndCreate(['tool' => $request->get('tool'), 'mode' => $request->get('mode')]));

        return Response::structured($showConnection->handle($connection)->toArray());
    }
}
