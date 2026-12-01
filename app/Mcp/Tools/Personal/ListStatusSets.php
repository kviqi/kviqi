<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\StatusSet\ListStatusSets as ListStatusSetsAction;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_status_sets')]
#[Description('The status sets in your stack: each one\'s statuses (the lanes on a board) in order, with their keys and types, and the projects, sprints and lists that use it. A change to a set changes every container that uses it.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListStatusSets extends StatusSetTool
{
    public function handle(ListStatusSetsAction $listStatusSets): ResponseFactory
    {
        $this->authorize('manage-status-sets');

        return Response::structured(['status_sets' => $listStatusSets->handle($this->person(), withContainers: true)->toArray()]);
    }
}
