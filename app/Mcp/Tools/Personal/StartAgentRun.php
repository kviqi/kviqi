<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentRun\CreateAgentRun;
use App\Actions\AgentRun\Data\CreateAgentRunData;
use App\Actions\AgentRun\GetAgentRun;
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

#[Name('start_agent_run')]
#[Description('Ask one of your agents to work on a task, with your own instructions. It runs on its machine and answers on the task. Follow it with get_agent_run.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class StartAgentRun extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The task id.')->required(),
            'agent' => $schema->string()->description('The agent id.')->required(),
            'prompt' => $schema->string()->description('What you want it to do.')->required(),
        ];
    }

    public function handle(Request $request, CreateAgentRun $createAgentRun, GetAgentRun $getAgentRun): ResponseFactory
    {
        $task = $this->requestedTask($request);
        $this->authorize('view', $task);

        $data = CreateAgentRunData::validateAndCreate([
            'agent_public_id' => $request->get('agent'),
            'prompt' => $request->get('prompt'),
        ]);

        return Response::structured($getAgentRun->handle($createAgentRun->handle($this->person(), $task, $data))->toArray());
    }
}
