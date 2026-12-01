<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentQuestion\Data\StartAgentWorkData;
use App\Actions\AgentQuestion\StartAgentWork as StartAgentWorkAction;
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

#[Name('start_agent_work')]
#[Description('Agree to the plan a coding agent made for a task with you, so it writes the code. get_task shows agents planning with you under agent_states (state planning, waiting_for_you true), and the plan is the comment there; reply in its thread to talk it through first. It starts a run that sees the plan and its replies. Follow it with get_agent_run.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class StartAgentWork extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The task id.')->required(),
            'agent' => $schema->string()->description('The agent id.')->required(),
        ];
    }

    public function handle(Request $request, StartAgentWorkAction $startAgentWork, GetAgentRun $getAgentRun): ResponseFactory
    {
        $task = $this->requestedTask($request);
        $this->authorize('view', $task);

        $data = StartAgentWorkData::validateAndCreate(['agent_public_id' => $request->get('agent')]);

        return Response::structured($getAgentRun->handle($startAgentWork->handle($this->person(), $task, $data))->toArray());
    }
}
