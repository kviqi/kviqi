<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Repository\Data\LinkContainerRepositoryData;
use App\Actions\Repository\LinkContainerRepository;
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

#[Name('link_repository')]
#[Description('Link one of the stack\'s repositories to a project or sprint, so coding agents on its tasks work on that repository.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class LinkRepository extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'container' => $schema->string()->description('The container id.')->required(),
            'repository' => $schema->string()->description('The repository id, from list_repositories.')->required(),
        ];
    }

    public function handle(Request $request, LinkContainerRepository $linkContainerRepository): ResponseFactory
    {
        $container = $this->access->container($this->idArgument($request, 'container'));
        $this->authorize('update', $container);

        $data = LinkContainerRepositoryData::validateAndCreate(['repository_public_id' => $request->get('repository')]);

        return Response::structured($linkContainerRepository->handle($container, $data)->toArray());
    }
}
