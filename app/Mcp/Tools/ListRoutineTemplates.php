<?php

namespace App\Mcp\Tools;

use App\Actions\Routine\ListRoutineTemplates as ListRoutineTemplatesAction;
use App\Enums\GatewayTool;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::ListRoutineTemplates->value)]
#[Description('The routines kviqi ships to start from, such as a weekly project status: each with its key, name, description, suggested schedule (without a time zone), instructions and the built-in skill it uses. Propose one with propose_routine and its template key, plus a scope (the project) and a time zone.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListRoutineTemplates extends AgentGatewayTool
{
    public function handle(ListRoutineTemplatesAction $listRoutineTemplates): ResponseFactory
    {
        return Response::structured(['templates' => $listRoutineTemplates->handle()->toArray()]);
    }
}
