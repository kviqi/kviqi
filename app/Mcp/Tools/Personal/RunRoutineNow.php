<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Routine\RunRoutineNow as RunRoutineNowAction;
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

#[Name('run_routine_now')]
#[Description('Run one of your routines once now, outside its schedule, which stays as it is. It starts when its agent\'s machine next checks in; follow it with get_agent_run. Nothing starts while one of its runs is still going.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class RunRoutineNow extends RoutineTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->routineArgumentSchema($schema);
    }

    public function handle(Request $request, RunRoutineNowAction $runRoutineNow): ResponseFactory
    {
        $routine = $this->requestedRoutine($request, 'run');

        return Response::structured($runRoutineNow->handle($this->person(), $routine)->toArray());
    }
}
