<?php

namespace App\Mcp\Tools;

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

#[Name(GatewayTool::ListSubtasks->value)]
#[Description('List the subtasks of a task, in order. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListSubtasks extends KviqiTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The parent task id.')->required(),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $parent = $this->requestedTask($request);

        $subtasks = $this->access->reachableTasks()
            ->where('parent_task_id', $parent->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return Response::structured(['subtasks' => $this->access->taskPayloads($subtasks)]);
    }
}
