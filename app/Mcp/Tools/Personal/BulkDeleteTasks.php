<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Task\BulkDeleteTasks as BulkDeleteTasksAction;
use App\Actions\Task\Data\BulkDeleteTasksData;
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

#[Name('bulk_delete_tasks')]
#[Description('Delete up to 200 tasks of one container at once, with their subtasks and comments. Either every task is deleted or none is. '.self::CONFIRM_FIRST_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class BulkDeleteTasks extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'container' => $schema->string()->description('The id of the container the tasks are in.')->required(),
            'tasks' => $schema->array()->items($schema->string())->description('The task ids.')->required(),
        ];
    }

    public function handle(Request $request, BulkDeleteTasksAction $bulkDeleteTasks): ResponseFactory
    {
        $data = BulkDeleteTasksData::validateAndCreate([
            'container_public_id' => $request->get('container'),
            'task_public_ids' => $request->get('tasks'),
        ]);

        return Response::structured($bulkDeleteTasks->handle($data, $this->person())->toArray());
    }
}
