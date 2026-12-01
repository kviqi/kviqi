<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentLane\ListAgentLaneRules;
use App\Actions\StatusSet\Data\StatusData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_agent_lanes')]
#[Description('Stack admins only. How each agent works a project\'s board: the lane (status) it listens on and starts from, whether it then starts only on tasks it is assigned to, and the lanes it moves a task into when it starts, when it is done, when it waits for an answer to a question, and, for a code review agent, when it asks for changes. Also lists the project\'s lanes and their keys.')]
#[IsReadOnly]
class ListAgentLanes extends AdminTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'container' => $schema->string()->description('The project, sprint or list id.')->required(),
        ];
    }

    public function handle(Request $request, ListAgentLaneRules $listAgentLaneRules): ResponseFactory
    {
        $container = $this->access->container($this->idArgument($request, 'container'));
        $this->authorize('manageAgentLanes', $container);

        $agents = $listAgentLaneRules->handle($container);

        return Response::structured([
            'lanes' => StatusData::collect($container->statusSet->statuses)->toArray(),
            'agents' => $agents->toArray(),
        ]);
    }
}
