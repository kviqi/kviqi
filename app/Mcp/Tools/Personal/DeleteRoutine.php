<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Routine\DeleteRoutine as DeleteRoutineAction;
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

#[Name('delete_routine')]
#[Description('Delete a routine, so it never runs again. What its runs did stays. You can delete your own; a stack admin can delete anyone\'s. '.self::CONFIRM_FIRST_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class DeleteRoutine extends RoutineTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->routineArgumentSchema($schema);
    }

    public function handle(Request $request, DeleteRoutineAction $deleteRoutine): ResponseFactory
    {
        $routine = $this->requestedRoutine($request, 'delete');
        $deleteRoutine->handle($this->person(), $routine);

        return Response::structured(['deleted' => $routine->public_id]);
    }
}
