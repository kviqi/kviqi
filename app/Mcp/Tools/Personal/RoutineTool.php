<?php

namespace App\Mcp\Tools\Personal;

use App\Models\AiRoutine;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;

/**
 * A tool on routines, with the same permissions as the routines page: the owner manages their
 * own, and a stack admin can also see, pause and delete anyone's.
 */
abstract class RoutineTool extends PersonalTool
{
    /**
     * The `routine` argument.
     *
     * @return array<string, mixed>
     */
    protected function routineArgumentSchema(JsonSchema $schema): array
    {
        return ['routine' => $schema->string()->description('The routine id, from list_routines.')->required()];
    }

    /**
     * The routine the `routine` argument names, if the person may do `$ability` to it.
     *
     * @throws AuthorizationException
     */
    protected function requestedRoutine(Request $request, string $ability): AiRoutine
    {
        $routine = $this->requested($request, AiRoutine::class, 'routine');
        $this->authorize($ability, $routine);

        return $routine;
    }
}
