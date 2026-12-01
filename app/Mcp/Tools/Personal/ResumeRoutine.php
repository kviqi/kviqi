<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Routine\ResumeRoutine as ResumeRoutineAction;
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

#[Name('resume_routine')]
#[Description('Resume one of your paused routines from now: it runs at its schedule\'s next time, with its failed-run count cleared.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ResumeRoutine extends RoutineTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->routineArgumentSchema($schema);
    }

    public function handle(Request $request, ResumeRoutineAction $resumeRoutine): ResponseFactory
    {
        $routine = $this->requestedRoutine($request, 'resume');

        return Response::structured($resumeRoutine->handle($this->person(), $routine)->toArray());
    }
}
