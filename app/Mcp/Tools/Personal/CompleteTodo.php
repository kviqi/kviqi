<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Todo\CompleteTodo as CompleteTodoAction;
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

#[Name('complete_todo')]
#[Description('Mark one of your todos as done.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class CompleteTodo extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'todo' => $schema->string()->description('The todo id.')->required(),
        ];
    }

    public function handle(Request $request, CompleteTodoAction $completeTodo): ResponseFactory
    {
        $todo = $this->requested($request, Todo::class, 'todo');
        $this->authorize('update', $todo);

        return Response::structured($completeTodo->handle($todo)->toArray());
    }
}
