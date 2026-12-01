<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Task\DeleteTask as DeleteTaskAction;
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

#[Name('delete_task')]
#[Description('Delete a task, with its subtasks and comments. '.self::CONFIRM_FIRST_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class DeleteTask extends PersonalTool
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

    public function handle(Request $request, DeleteTaskAction $deleteTask): ResponseFactory
    {
        $task = $this->requestedTask($request);
        $this->authorize('delete', $task);

        $deleteTask->handle($task);

        return Response::structured(['deleted' => $task->public_id]);
    }
}
