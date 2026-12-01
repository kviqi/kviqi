<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Routine\Data\SetRoutinesEnabledData;
use App\Actions\Routine\SetRoutinesEnabled as SetRoutinesEnabledAction;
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

#[Name('set_routines_enabled')]
#[Description('Turn routines on or off for the whole stack. Off, no routine starts and nobody can make new ones; they keep their settings. On again, a routine more than 12 hours late is skipped as missed. Stack admins only.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class SetRoutinesEnabled extends AdminTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'enabled' => $schema->boolean()->description('true turns routines on, false off.')->required(),
        ];
    }

    public function handle(Request $request, SetRoutinesEnabledAction $setRoutinesEnabled): ResponseFactory
    {
        $this->authorize('manage-stack-routines');

        $data = SetRoutinesEnabledData::validateAndCreate(['enabled' => $request->get('enabled')]);

        return Response::structured($setRoutinesEnabled->handle($this->person(), $data)->toArray());
    }
}
