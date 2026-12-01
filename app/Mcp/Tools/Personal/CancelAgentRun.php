<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentRun\CancelAgentRun as CancelAgentRunAction;
use App\Actions\AgentRun\GetAgentRun;
use App\Models\AiRun;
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

#[Name('cancel_agent_run')]
#[Description('Stop an agent run that is queued or working.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class CancelAgentRun extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'run' => $schema->string()->description('The run id.')->required(),
        ];
    }

    public function handle(Request $request, CancelAgentRunAction $cancelAgentRun, GetAgentRun $getAgentRun): ResponseFactory
    {
        $run = $this->requested($request, AiRun::class, 'run');
        $this->authorize('cancel', $run);

        return Response::structured($getAgentRun->handle($cancelAgentRun->handle($run))->toArray());
    }
}
