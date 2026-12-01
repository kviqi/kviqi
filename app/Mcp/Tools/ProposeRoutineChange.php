<?php

namespace App\Mcp\Tools;

use App\Actions\AgentApproval\ProposeAgentAction;
use App\Enums\GatewayTool;
use App\Enums\RoutineChangeProposal;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::ProposeRoutineChange->value)]
#[Description('Propose a change to one of the routines you do for the person you work for (from list_routines): "update" with only the settings to change, or "pause", "resume" or "delete". Only routines that use you. Nothing changes until they approve it: the tool returns "pending" with an approval id. For an update, a schedule or delivery replaces the old one whole, and permissions change only the actions named. '.RoutineToolSchema::SCHEDULE_NOTE.' '.RoutineToolSchema::PERMISSIONS_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class ProposeRoutineChange extends AgentGatewayTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'routine' => $schema->string()->description('The routine id, from list_routines.')->required(),
            'change' => $schema->string()->enum(array_column(RoutineChangeProposal::cases(), 'value'))->required(),
            ...RoutineToolSchema::fields($schema, withAgent: false),
        ];
    }

    /**
     * @throws AuthorizationException when the person has no routine with that id that uses you
     * @throws ValidationException when the change can't be made
     */
    public function handle(Request $request, ProposeAgentAction $proposeAgentAction): ResponseFactory
    {
        $arguments = $request->validate(['change' => ['required', Rule::enum(RoutineChangeProposal::class)]]);
        $routine = $this->requestersRoutine($request, usingRunAgent: true);

        return $this->respond($proposeAgentAction->routineChange(
            $this->gateway->run(),
            $this->gateway->viewer(),
            $this->gateway->author(),
            $routine,
            RoutineChangeProposal::from($arguments['change']),
            $request->all(),
            $this->mode(),
        ));
    }
}
