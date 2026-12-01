<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Routine\ListRoutineRuns as ListRoutineRunsAction;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_routine_runs')]
#[Description('A routine\'s history, newest first, 20 to a page: its runs with their status and answer, failed ones with their error, and the times it was missed because its agent\'s machine was off. Open a run in full, with what it did, with get_agent_run.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListRoutineRuns extends RoutineTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->routineArgumentSchema($schema),
            'page' => $schema->integer()->min(1)->description('The page, from 1.'),
        ];
    }

    public function handle(Request $request, ListRoutineRunsAction $listRoutineRuns): ResponseFactory
    {
        $arguments = $request->validate(['page' => ['nullable', 'integer', 'min:1']]);
        $routine = $this->requestedRoutine($request, 'view');

        return Response::structured($listRoutineRuns->handle($this->person(), $routine, (int) ($arguments['page'] ?? 1))->toArray());
    }
}
