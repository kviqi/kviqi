<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Routine\GetRoutine as GetRoutineAction;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_routine')]
#[Description('One routine with all its settings (schedule, instructions, skills, scope, permissions, delivery) and its latest changes. Its runs and missed times are in list_routine_runs; open a run in full with get_agent_run.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetRoutine extends RoutineTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->routineArgumentSchema($schema);
    }

    public function handle(Request $request, GetRoutineAction $getRoutine): ResponseFactory
    {
        $routine = $this->requestedRoutine($request, 'view');

        return Response::structured($getRoutine->handle($this->person(), $routine)->toArray());
    }
}
