<?php

namespace App\Mcp\Tools;

use App\Actions\Routine\Data\RoutineData;
use App\Actions\Routine\GetRoutineSettings;
use App\Actions\Routine\ListRoutines as ListRoutinesAction;
use App\Enums\GatewayTool;
use App\Models\AiRoutine;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::ListRoutines->value)]
#[Description('The routines of the person you work for: jobs agents do on a schedule by themselves, for them. Each has its agent, schedule in words, what it may do, where its answer goes, status, and next and last run. Use it to answer "what routines do I have?" or before proposing a change with propose_routine_change. Its settings say whether routines are on and whether email works here (email_available).')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListRoutines extends AgentGatewayTool
{
    /**
     * Each routine without its private parts when this run may not be told them (`mayShowRoutine()`).
     */
    public function handle(ListRoutinesAction $listRoutines, GetRoutineSettings $getRoutineSettings): ResponseFactory
    {
        $viewer = $this->gateway->viewer();
        $routines = AiRoutine::query()
            ->withoutGlobalScope('stack')
            ->where('owner_user_id', $viewer->id)
            ->get(['id', 'public_id', 'container_id'])
            ->keyBy('public_id');

        return Response::structured([
            'routines' => $listRoutines->handle($viewer)
                ->map(fn (RoutineData $data): array => $this->routineForRun($data, $routines[$data->public_id])->toArray())
                ->all(),
            'settings' => $getRoutineSettings->handle($viewer)->toArray(),
        ]);
    }
}
