<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Task\ChangeTaskStatus as ChangeTaskStatusAction;
use App\Actions\Task\Data\ChangeTaskStatusData;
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

#[Name('change_task_status')]
#[Description('Move a task to another status of its container, such as done. get_container lists the statuses and their keys.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ChangeTaskStatus extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The task id.')->required(),
            'status_key' => $schema->string()->required(),
            'sync_subtasks' => $schema->boolean()->description('Move its subtasks to the same status too.'),
        ];
    }

    public function handle(Request $request, ChangeTaskStatusAction $changeTaskStatus): ResponseFactory
    {
        $task = $this->requestedTask($request);
        $this->authorize('changeStatus', $task);

        $data = ChangeTaskStatusData::validateAndCreate([
            'status_key' => $request->get('status_key'),
            'sync_subtasks' => $request->get('sync_subtasks', false),
        ]);

        return Response::structured($changeTaskStatus->handle($task, $data, $this->person())->toArray());
    }
}
