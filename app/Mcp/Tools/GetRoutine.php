<?php

namespace App\Mcp\Tools;

use App\Actions\Routine\Helpers\BuildRoutineData;
use App\Actions\Routine\ListRoutineRuns;
use App\Enums\GatewayTool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::GetRoutine->value)]
#[Description('One routine of the person you work for, with all its settings and its last '.GetRoutine::RECENT_RUNS.' runs and missed times: each run\'s status, time and answer. Use it to explain, say, why last Friday\'s run failed. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetRoutine extends AgentGatewayTool
{
    public const int RECENT_RUNS = 5;

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return ['routine' => $schema->string()->description('The routine id, from list_routines.')->required()];
    }

    /**
     * Its instructions, scope, delivery and its runs' answers and emails are left out when the
     * run answers where others may read it, or can't reach its scope (`mayShowRoutine()`).
     *
     * @throws AuthorizationException when the person you work for has no routine with that id
     */
    public function handle(Request $request, BuildRoutineData $buildRoutineData, ListRoutineRuns $listRoutineRuns): ResponseFactory
    {
        $viewer = $this->gateway->viewer();
        $routine = $this->requestersRoutine($request);
        $runs = $listRoutineRuns->handle($viewer, $routine, perPage: self::RECENT_RUNS, withPrivate: $this->gateway->mayShowRoutine($routine))->runs;

        return Response::structured([
            'routine' => $this->routineForRun($buildRoutineData->one($routine, $viewer), $routine)->toArray(),
            'runs' => array_map(fn ($run): array => $run->toArray(), $runs),
        ]);
    }
}
