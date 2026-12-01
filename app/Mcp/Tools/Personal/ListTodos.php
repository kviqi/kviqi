<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Todo\Data\ListTodosData;
use App\Actions\Todo\ListTodos as ListTodosAction;
use App\Models\Todo;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_todos')]
#[Description('Your personal todos, by deadline. Agents add todos for you when they answer, and you add your own. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListTodos extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'include_completed' => $schema->boolean()->description('Also list done todos.'),
        ];
    }

    public function handle(Request $request, ListTodosAction $listTodos): ResponseFactory
    {
        $this->authorize('viewAny', Todo::class);

        $data = ListTodosData::validateAndCreate(['include_completed' => (bool) $request->get('include_completed', false)]);

        return Response::structured(['todos' => $listTodos->handle($this->person(), $data, 100)->toArray()]);
    }
}
