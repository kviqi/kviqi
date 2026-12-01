<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Task\ListTasks as ListTasksAction;
use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_tasks')]
#[Description('List tasks you can see, in board order, 25 a page. Give a container id to list one project, sprint or list. Use search_workspace to find tasks by text. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListTasks extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'container' => $schema->string()->description('A container id.'),
            'page' => $schema->integer()->description('The page, from 1.'),
        ];
    }

    public function handle(Request $request, ListTasksAction $listTasks): ResponseFactory
    {
        $arguments = $request->validate([
            'container' => ['nullable', 'string', 'max:32'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->authorize('viewAny', Task::class);

        $container = isset($arguments['container']) ? $this->access->container($arguments['container'])->public_id : null;
        $tasks = $listTasks->handle($this->person(), $container, $arguments['page'] ?? null);

        return Response::structured([
            'tasks' => $tasks->getCollection()->toArray(),
            'page' => $tasks->currentPage(),
            'last_page' => $tasks->lastPage(),
            'total' => $tasks->total(),
        ]);
    }
}
