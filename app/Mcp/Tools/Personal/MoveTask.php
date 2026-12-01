<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Task\Data\MoveTaskToContainerData;
use App\Actions\Task\MoveTaskToContainer;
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

#[Name('move_task')]
#[Description('Move a task to another project, sprint or list.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class MoveTask extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'task' => $schema->string()->description('The task id.')->required(),
            'container' => $schema->string()->description('The container id to move it to.')->required(),
        ];
    }

    public function handle(Request $request, MoveTaskToContainer $moveTaskToContainer): ResponseFactory
    {
        $task = $this->requestedTask($request);
        $this->authorize('update', $task);

        $data = MoveTaskToContainerData::validateAndCreate(['container_public_id' => $request->get('container')]);

        return Response::structured($moveTaskToContainer->handle($task, $data, $this->person())->toArray());
    }
}
