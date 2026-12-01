<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Team\ListTeams as ListTeamsAction;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_teams')]
#[Description('Stack admins only. The teams in your stack, which tasks can belong to.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListTeams extends AdminTool
{
    public function handle(ListTeamsAction $listTeams): ResponseFactory
    {
        $this->authorize('manage-teams');

        return Response::structured(['teams' => $listTeams->handle($this->person())->toArray()]);
    }
}
