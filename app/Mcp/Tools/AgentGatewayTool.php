<?php

namespace App\Mcp\Tools;

use App\Actions\AgentApproval\Data\AgentActionResultData;
use App\Actions\AgentGateway\Helpers\RunGatewayContext;
use App\Actions\Routine\Data\RoutineData;
use App\Enums\GatewayTool;
use App\Enums\RoutinePermission;
use App\Models\AiRoutine;
use App\Models\Task;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;

/**
 * A tool only the agent gateway has. It is listed and callable only when the run's token
 * grants it, and it reaches only what `RunGatewayContext` allows the run.
 */
abstract class AgentGatewayTool extends KviqiTool
{
    public function __construct(
        protected readonly RunGatewayContext $gateway,
    ) {
        parent::__construct($gateway);
    }

    /**
     * What the run may do with this tool now: act, propose or nothing.
     */
    protected function mode(): RoutinePermission
    {
        return $this->gateway->mode(GatewayTool::from($this->name()));
    }

    /**
     * What the run may do with this tool on this task now (`RunGatewayContext::modeOn()`).
     */
    protected function modeOn(Task $task): RoutinePermission
    {
        return $this->gateway->modeOn(GatewayTool::from($this->name()), $task);
    }

    /**
     * Every write tool answers the same way: `done` with what was done, or `pending` with the approval id.
     */
    protected function respond(AgentActionResultData $result): ResponseFactory
    {
        return Response::structured($result->toArray());
    }

    /**
     * The routine the `routine` argument names: one of the requester's in their stack, and,
     * with `$usingRunAgent`, one that uses this run's agent.
     *
     * @throws AuthorizationException when there is none
     */
    protected function requestersRoutine(Request $request, bool $usingRunAgent = false): AiRoutine
    {
        $viewer = $this->gateway->viewer();
        $publicId = $this->idArgument($request, 'routine');

        return AiRoutine::query()
            ->withoutGlobalScope('stack')
            ->with('agent')
            ->where('public_id', $publicId)
            ->where('stack_id', $viewer->stack_id)
            ->where('owner_user_id', $viewer->id)
            ->when($usingRunAgent, fn ($routines) => $routines->where('agent_id', $this->gateway->run()->agent_id))
            ->first()
            ?? throw new AuthorizationException($usingRunAgent
                ? "No routine {$publicId} of the person you work for uses you."
                : "No routine {$publicId} of the person you work for exists.");
    }

    /**
     * A routine as this run may be told it: without its private parts when `mayShowRoutine()` says no.
     */
    protected function routineForRun(RoutineData $data, AiRoutine $routine): RoutineData
    {
        return $this->gateway->mayShowRoutine($routine) ? $data : $data->except('instructions', 'scope', 'delivery_target_name', 'delivery', 'allowed_recipients');
    }
}
