<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Routine\ListRoutineTemplates as ListRoutineTemplatesAction;
use App\Models\AiRoutine;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_routine_templates')]
#[Description('The routines kviqi ships to start from, such as a weekly project status: each with its key, name, description, suggested schedule (without a time zone: use the person\'s), instructions and the built-in skill it uses. Start one with create_routine and its template key, plus an agent, a scope (the project) and a time zone. Every template needs a scope.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListRoutineTemplates extends RoutineTool
{
    public function handle(ListRoutineTemplatesAction $listRoutineTemplates): ResponseFactory
    {
        $this->authorize('viewAny', AiRoutine::class);

        return Response::structured(['templates' => $listRoutineTemplates->handle()->toArray()]);
    }
}
