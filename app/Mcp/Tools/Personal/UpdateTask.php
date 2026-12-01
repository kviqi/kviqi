<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Task\Data\UpdateTaskData;
use App\Actions\Task\UpdateTask as UpdateTaskAction;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('update_task')]
#[Description('Change a task\'s title, description, type, due date, priority or estimate. Only the fields you give change; give null to clear one. To change its status use change_task_status, its assignees assign_task, and its container move_task.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class UpdateTask extends PersonalTool
{
    private const array FIELDS = ['title', 'description', 'type', 'due_date', 'priority', 'time_estimate_minutes', 'sprint_points'];

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The task id.')->required(),
            'title' => $schema->string(),
            'description' => $schema->string()->description('Markdown. It replaces the whole description.'),
            'type' => $schema->string()->enum(['task', 'bug', 'idea', 'notes']),
            'due_date' => $schema->string()->description('YYYY-MM-DD.'),
            'priority' => $schema->string()->enum(['low', 'medium', 'high', 'urgent']),
            'time_estimate_minutes' => $schema->integer(),
            'sprint_points' => $schema->integer(),
        ];
    }

    public function handle(Request $request, UpdateTaskAction $updateTask): ResponseFactory
    {
        $task = $this->requestedTask($request);
        $this->authorize('update', $task);

        $data = UpdateTaskData::validateAndCreate(Arr::only($request->all(), self::FIELDS));

        return Response::structured($updateTask->handle($task, $data, $this->person())->toArray());
    }
}
