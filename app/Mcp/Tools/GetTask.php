<?php

namespace App\Mcp\Tools;

use App\Actions\AgentQuestion\Helpers\ListTaskAgentStates;
use App\Enums\GatewayTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::GetTask->value)]
#[Description('Get one task by its id: title, description, status, assignees, container, due date, tags and subtask count, and agents waiting for an answer to a question they asked on it. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetTask extends KviqiTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The task id, such as "AB12CD34EF".')->required(),
        ];
    }

    /**
     * With where each agent is with the task, such as waiting for someone's answer to its question.
     */
    public function handle(Request $request, ListTaskAgentStates $listTaskAgentStates): ResponseFactory
    {
        $task = $this->requestedTask($request);

        return Response::structured([
            ...$this->access->taskPayload($task),
            'agent_states' => $listTaskAgentStates->handle($task, $this->access->viewer())->toArray(),
        ]);
    }
}
