<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Routine\CreateRoutine as CreateRoutineAction;
use App\Actions\Routine\Data\CreateRoutineData;
use App\Actions\Routine\Helpers\RoutineInput;
use App\Enums\RoutineTemplate;
use App\Mcp\Tools\RoutineToolSchema;
use App\Models\AiRoutine;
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

#[Name('create_routine')]
#[Description('Make a routine: an agent that does a job on a schedule by itself, as you, such as "every Friday at 8, write me the status of the launch project". agent is needed, and name, instructions and schedule unless a template fills them. It runs on the agent\'s machine while that machine is on; a run more than 12 hours late is skipped and shows as missed. '.RoutineToolSchema::SCHEDULE_NOTE.' '.RoutineToolSchema::PERMISSIONS_NOTE.' '.RoutineToolSchema::EMAIL_NOTE.' Example: {"agent": "AB12CD34EF", "name": "Launch status", "instructions": "Write the status of this project: what got done, what is stuck, what is next.", "schedule": {"frequency": "weekly", "days": [5], "time": "08:00", "timezone": "Europe/Copenhagen"}, "scope": "PR0J3CT1D0", "permissions": {"comment": "ask_first"}, "delivery": {"kind": "inbox"}}.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class CreateRoutine extends RoutineTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        $fields = RoutineToolSchema::fields($schema);

        $fields['agent'] = $fields['agent']->required();

        return [
            'template' => $schema->string()->enum(array_column(RoutineTemplate::cases(), 'value'))->description('Start from a template, from list_routine_templates: it fills the name, instructions, skills, schedule, permissions and delivery you leave out. Templates need a scope.'),
            'timezone' => $schema->string()->description('With a template and no schedule: the IANA time zone for its schedule, such as "Europe/Copenhagen".'),
            ...$fields,
        ];
    }

    public function handle(Request $request, CreateRoutineAction $createRoutine, RoutineInput $routineInput): ResponseFactory
    {
        $this->authorize('create', AiRoutine::class);

        $data = CreateRoutineData::validateAndCreate($routineInput->forNew($request->all(), $this->person()));

        return Response::structured($createRoutine->handle($this->person(), $data)->toArray());
    }
}
