<?php

namespace App\Mcp\Tools;

use App\Actions\TaskComment\ListTaskComments as ListTaskCommentsAction;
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

#[Name(GatewayTool::ListTaskComments->value)]
#[Description('List the comments on a task as threads, oldest first, each with its replies. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListTaskComments extends KviqiTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The task id.')->required(),
        ];
    }

    public function handle(Request $request, ListTaskCommentsAction $listTaskComments): ResponseFactory
    {
        return Response::structured([
            'comments' => $listTaskComments->handle($this->access->author(), $this->requestedTask($request))->toArray(),
        ]);
    }
}
