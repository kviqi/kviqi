<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentLane\Data\SaveAgentLaneRuleData;
use App\Actions\AgentLane\SaveAgentLaneRule;
use App\Models\AiAgent;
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

#[Name('set_agent_lanes')]
#[Description('Stack admins only. Set how an agent works a project\'s board. Every lane is a status key from list_agent_lanes, and is optional: leave one out for none. It replaces the agent\'s whole rule in the project, so send every lane it should keep. An agent listening on a lane starts when a task moves into it, and with only_when_assigned only on tasks it is assigned to. A code review agent moves a task into done_lane when it approves, and into changes_lane when it asks for changes.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class SetAgentLanes extends AdminTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'container' => $schema->string()->description('The project, sprint or list id.')->required(),
            'agent' => $schema->string()->description('The agent id, from list_agents.')->required(),
            'listen_lane' => $schema->string()->description('The lane it listens on.'),
            'only_when_assigned' => $schema->boolean()->description('Start from its lane only on tasks it is assigned to.'),
            'start_lane' => $schema->string()->description('Where it moves a task when it starts on it.'),
            'done_lane' => $schema->string()->description('Where it moves a task when it is done, or a review approves.'),
            'changes_lane' => $schema->string()->description('Code review agents only: where it moves a task it asks changes for.'),
            'waiting_lane' => $schema->string()->description('Where it moves a task while it waits for an answer to a question it asked on the task. Leave out to keep the task where it is.'),
        ];
    }

    public function handle(Request $request, SaveAgentLaneRule $saveAgentLaneRule): ResponseFactory
    {
        $container = $this->access->container($this->idArgument($request, 'container'));
        $this->authorize('manageAgentLanes', $container);

        $agent = $this->requested($request, AiAgent::class, 'agent');

        $data = SaveAgentLaneRuleData::validateAndCreate([
            'listen_status_key' => $request->get('listen_lane'),
            'only_when_assigned' => (bool) $request->get('only_when_assigned', false),
            'start_status_key' => $request->get('start_lane'),
            'done_status_key' => $request->get('done_lane'),
            'changes_status_key' => $request->get('changes_lane'),
            'waiting_status_key' => $request->get('waiting_lane'),
        ]);

        return Response::structured($saveAgentLaneRule->handle($container, $agent, $data)->toArray());
    }
}
