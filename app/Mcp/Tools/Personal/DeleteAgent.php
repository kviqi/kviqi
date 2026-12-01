<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Agent\DeleteAgent as DeleteAgentAction;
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

#[Name('delete_agent')]
#[Description('Delete an agent: its runs stop and it comes off its tasks and projects. What it wrote stays. '.self::CONFIRM_FIRST_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class DeleteAgent extends AgentTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->agentArgumentSchema($schema);
    }

    public function handle(Request $request, DeleteAgentAction $deleteAgent): ResponseFactory
    {
        $agent = $this->requestedAgent($request, 'delete');
        $deleteAgent->handle($agent);

        return Response::structured(['deleted' => $agent->public_id]);
    }
}
