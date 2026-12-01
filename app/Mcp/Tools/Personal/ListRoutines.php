<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Routine\GetRoutineSettings;
use App\Actions\Routine\ListRoutines as ListRoutinesAction;
use App\Models\AiRoutine;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_routines')]
#[Description('Your routines: agents that work on a schedule by themselves, as you. Each has its schedule in words, status, next and last run. A stack admin can ask for all of the stack\'s with all true. Also says whether routines are on for the stack.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListRoutines extends RoutineTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'all' => $schema->boolean()->description('Stack admins only: every routine in the stack, not just yours.'),
        ];
    }

    public function handle(Request $request, ListRoutinesAction $listRoutines, GetRoutineSettings $getRoutineSettings): ResponseFactory
    {
        $this->authorize('viewAny', AiRoutine::class);

        return Response::structured([
            'routines' => $listRoutines->handle($this->person(), (bool) $request->get('all', false))->toArray(),
            'settings' => $getRoutineSettings->handle($this->person())->toArray(),
        ]);
    }
}
