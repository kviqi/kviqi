<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentRuntime\Data\AgentRuntimeData;
use App\Actions\AgentRuntime\Data\RenameRuntimeData;
use App\Actions\AgentRuntime\RenameRuntime as RenameRuntimeAction;
use App\Models\AiRuntime;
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

#[Name('rename_runtime')]
#[Description('Rename one of your runtimes, or a shared one if you are a stack admin, so it is easy to tell apart when picking where an agent runs. Find its id with list_runtimes.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class RenameRuntime extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'runtime' => $schema->string()->description('The runtime id.')->required(),
            'name' => $schema->string()->description('The new name, such as "Work laptop".')->required(),
        ];
    }

    public function handle(Request $request, RenameRuntimeAction $renameRuntime): ResponseFactory
    {
        $runtime = $this->requested($request, AiRuntime::class, 'runtime');
        $this->authorize('update', $runtime);

        $data = RenameRuntimeData::validateAndCreate(['name' => $request->get('name')]);
        $renamed = $renameRuntime->handle($runtime, $data)->loadMissing('owner');

        return Response::structured(AgentRuntimeData::fromModel($renamed, $this->person())->toArray());
    }
}
