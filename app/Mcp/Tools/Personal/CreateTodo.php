<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Todo\CreateTodo as CreateTodoAction;
use App\Actions\Todo\Data\CreateTodoData;
use App\Models\Todo;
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

#[Name('create_todo')]
#[Description('Add a personal todo for yourself, optionally linked to a task.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class CreateTodo extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('Required unless task is given.'),
            'description' => $schema->string(),
            'deadline' => $schema->string()->description('YYYY-MM-DD.'),
            'task' => $schema->string()->description('A task id to link it to.'),
        ];
    }

    public function handle(Request $request, CreateTodoAction $createTodo): ResponseFactory
    {
        $this->authorize('create', Todo::class);

        $task = $this->optionalTask($request->get('task'));

        $data = CreateTodoData::validateAndCreate([
            'title' => $request->get('title'),
            'description' => $request->get('description'),
            'deadline' => $request->get('deadline'),
            'task_public_id' => $task?->public_id,
        ]);

        return Response::structured($createTodo->handle($this->person(), $data)->toArray());
    }
}
