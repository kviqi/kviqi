<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Task\CreateSubtask;
use App\Actions\Task\CreateTask as CreateTaskAction;
use App\Actions\Task\Data\CreateSubtaskData;
use App\Actions\Task\Data\CreateTaskData;
use App\Models\Task;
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

#[Name('create_task')]
#[Description('Create a task in a project, sprint or list, or a subtask under another task by giving parent instead of container. Assignees are people\'s emails; to put an agent on it, use assign_task afterwards.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class CreateTask extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'container' => $schema->string()->description('The container id. Required unless parent is given.'),
            'parent' => $schema->string()->description('A task id, to create a subtask of it.'),
            'title' => $schema->string()->required(),
            'type' => $schema->string()->enum(['task', 'bug', 'idea', 'notes'])->description('Defaults to task.'),
            'description' => $schema->string()->description('Markdown.'),
            'due_date' => $schema->string()->description('YYYY-MM-DD.'),
            'status_key' => $schema->string()->description('A status key of the container. Defaults to its first status.'),
            'priority' => $schema->string()->enum(['low', 'medium', 'high', 'urgent']),
            'assignee_emails' => $schema->array()->items($schema->string())->description('Emails of people in the container.'),
        ];
    }

    public function handle(Request $request, CreateTaskAction $createTask, CreateSubtask $createSubtask): ResponseFactory
    {
        $fields = Arr::only($request->all(), ['title', 'description', 'due_date', 'status_key', 'priority', 'assignee_emails']);
        $fields['type'] = $request->get('type') ?? 'task';
        $parentId = $request->get('parent');

        if (is_string($parentId)) {
            $parent = $this->access->task($parentId);
            $this->authorize('update', $parent);

            return Response::structured($createSubtask->handle($parent, $this->person(), CreateSubtaskData::validateAndCreate($fields))->toArray());
        }

        $this->authorize('create', Task::class);
        $fields['container_public_id'] = $request->get('container');

        return Response::structured($createTask->handle($this->person(), CreateTaskData::validateAndCreate($fields))->toArray());
    }
}
