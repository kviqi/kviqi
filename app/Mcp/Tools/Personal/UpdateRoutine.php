<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Routine\Data\UpdateRoutineData;
use App\Actions\Routine\Helpers\RoutineInput;
use App\Actions\Routine\UpdateRoutine as UpdateRoutineAction;
use App\Mcp\Tools\RoutineToolSchema;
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

#[Name('update_routine')]
#[Description('Change one of your routines. Only what you give changes: a schedule or delivery you give replaces the old one whole, and permissions you give change only the actions you name. Give scope "" to remove its scope. '.RoutineToolSchema::SCHEDULE_NOTE.' '.RoutineToolSchema::PERMISSIONS_NOTE.' '.RoutineToolSchema::EMAIL_NOTE.' Pause or resume it with pause_routine and resume_routine.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class UpdateRoutine extends RoutineTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->routineArgumentSchema($schema),
            ...RoutineToolSchema::fields($schema),
        ];
    }

    public function handle(Request $request, UpdateRoutineAction $updateRoutine, RoutineInput $routineInput): ResponseFactory
    {
        $routine = $this->requestedRoutine($request, 'update');
        $data = UpdateRoutineData::validateAndCreate($routineInput->changed($routineInput->fromRoutine($routine), $request->all()));

        return Response::structured($updateRoutine->handle($this->person(), $routine, $data)->toArray());
    }
}
