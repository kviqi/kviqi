<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Routine\PauseRoutine as PauseRoutineAction;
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

#[Name('pause_routine')]
#[Description('Pause a routine, so it doesn\'t run until it is resumed. A run already going finishes. You can pause your own; a stack admin can pause anyone\'s.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class PauseRoutine extends RoutineTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->routineArgumentSchema($schema);
    }

    public function handle(Request $request, PauseRoutineAction $pauseRoutine): ResponseFactory
    {
        $routine = $this->requestedRoutine($request, 'pause');

        return Response::structured($pauseRoutine->handle($this->person(), $routine)->toArray());
    }
}
