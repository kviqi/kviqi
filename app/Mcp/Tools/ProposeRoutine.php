<?php

namespace App\Mcp\Tools;

use App\Actions\AgentApproval\ProposeAgentAction;
use App\Actions\Routine\Data\CreateRoutineData;
use App\Actions\Routine\Helpers\RoutineInput;
use App\Enums\GatewayTool;
use App\Enums\RoutineTemplate;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::ProposeRoutine->value)]
#[Description('Propose a routine you will do for the person you work for: a job you then do on a schedule by yourself, as them, such as "every Friday at 8, write the status of the launch project". When they ask for something that sounds recurring (the same request again, "every week", "each morning"), offer to make it a routine, and propose one only once they agree. Nothing is made until they approve it: the tool returns "pending" with an approval id, so never say the routine exists before then. name, instructions and schedule are needed unless a template fills them (list_routine_templates). '.RoutineToolSchema::SCHEDULE_NOTE.' '.RoutineToolSchema::PERMISSIONS_NOTE.' Keep actions off unless they asked for them. '.RoutineToolSchema::EMAIL_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class ProposeRoutine extends AgentGatewayTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'template' => $schema->string()->enum(array_column(RoutineTemplate::cases(), 'value'))->description('Start from a template: it fills the name, instructions, skills, schedule, permissions and delivery you leave out. Templates need a scope.'),
            'timezone' => $schema->string()->description('With a template and no schedule: the IANA time zone for its schedule, such as "Europe/Copenhagen".'),
            ...RoutineToolSchema::fields($schema, withAgent: false),
        ];
    }

    /**
     * @throws ValidationException when the routine couldn't be made as it is
     */
    public function handle(Request $request, ProposeAgentAction $proposeAgentAction, RoutineInput $routineInput): ResponseFactory
    {
        $run = $this->gateway->run();
        $data = CreateRoutineData::validateAndCreate($routineInput->forNew([
            ...$request->all(),
            'agent' => $run->agent->public_id,
        ], $this->gateway->viewer()));

        return $this->respond($proposeAgentAction->routine($run, $this->gateway->viewer(), $this->gateway->author(), $data, $this->mode()));
    }
}
