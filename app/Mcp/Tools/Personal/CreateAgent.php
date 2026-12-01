<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Agent\CreateAgent as CreateAgentAction;
use App\Actions\Agent\Data\CreateAgentData;
use App\Models\AiAgent;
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

#[Name('create_agent')]
#[Description('Add an agent: name, kind, runtime and tool are needed. It runs on one of the machines in list_runtimes. On your own machine it is yours; on a shared machine, which only a stack admin can pick, it is shared with the stack. Give it skills with create_skill.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class CreateAgent extends AgentTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->agentFieldsSchema($schema);
    }

    public function handle(Request $request, CreateAgentAction $createAgent): ResponseFactory
    {
        $this->authorize('create', AiAgent::class);

        $data = CreateAgentData::validateAndCreate([
            ...$request->all(['name', 'kind', 'tool', 'instructions', 'model', 'avatar_emoji', 'plan_first', 'run_cost_cap_usd']),
            'runtime_public_id' => $request->get('runtime'),
        ]);

        return Response::structured($createAgent->handle($this->person(), $data)->toArray());
    }
}
