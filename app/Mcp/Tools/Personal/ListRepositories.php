<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Repository\ListRepositories as ListRepositoriesAction;
use App\Models\AiRepository;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_repositories')]
#[Description('Stack admins only. The GitHub repositories coding agents may work on, with their setup and test commands.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListRepositories extends AdminTool
{
    public function handle(ListRepositoriesAction $listRepositories): ResponseFactory
    {
        $this->authorize('viewAny', AiRepository::class);

        return Response::structured(['repositories' => $listRepositories->handle($this->person())->toArray()]);
    }
}
