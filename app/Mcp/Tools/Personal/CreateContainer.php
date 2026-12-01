<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Container\CreateContainer as CreateContainerAction;
use App\Actions\Container\Data\CreateContainerData;
use App\Models\Container;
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

#[Name('create_container')]
#[Description('Create a project or a list. It uses one of the stack\'s status sets: get_container on an existing project shows its status_set_key.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class CreateContainer extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->enum(['project', 'list'])->required(),
            'name' => $schema->string()->required(),
            'description' => $schema->string(),
            'status_set_key' => $schema->string()->description('The key of the status set its tasks use.')->required(),
            'start_date' => $schema->string()->description('YYYY-MM-DD.'),
            'end_date' => $schema->string()->description('YYYY-MM-DD.'),
        ];
    }

    public function handle(Request $request, CreateContainerAction $createContainer): ResponseFactory
    {
        $this->authorize('create', Container::class);

        $data = CreateContainerData::validateAndCreate($request->all());

        return Response::structured($createContainer->handle($this->person(), $data)->toArray());
    }
}
