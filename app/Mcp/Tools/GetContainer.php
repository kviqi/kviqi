<?php

namespace App\Mcp\Tools;

use App\Actions\Container\GetContainer as GetContainerAction;
use App\Enums\GatewayTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::GetContainer->value)]
#[Description('Get one container (a project, list or sprint) by its id: name, description, type, statuses, members and task count. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetContainer extends KviqiTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'container' => $schema->string()->description('The container id.')->required(),
        ];
    }

    public function handle(Request $request, GetContainerAction $getContainer): ResponseFactory
    {
        $container = $this->access->container($this->idArgument($request, 'container'));

        return Response::structured($getContainer->handle($container)->toArray());
    }
}
