<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Agent\Data\UpdateAgentData;
use App\Actions\Agent\UpdateAgent as UpdateAgentAction;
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

#[Name('update_agent')]
#[Description('Change an agent, or pause it with active false. Only the fields you give change. You can change your own agents; a stack admin changes shared ones.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class UpdateAgent extends AgentTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->agentArgumentSchema($schema),
            ...$this->agentFieldsSchema($schema),
            'active' => $schema->boolean()->description('false pauses it: it takes no new work until it is active again.'),
        ];
    }

    public function handle(Request $request, UpdateAgentAction $updateAgent): ResponseFactory
    {
        $agent = $this->requestedAgent($request, 'update');
        $agent->loadMissing('runtime');

        $data = UpdateAgentData::validateAndCreate([
            'name' => $request->get('name', $agent->name),
            'kind' => $request->get('kind', $agent->kind->value),
            'active' => $request->get('active', $agent->active),
            'runtime_public_id' => $request->get('runtime', $agent->runtime?->public_id),
            'tool' => $request->get('tool', $agent->tool),
            'instructions' => $request->get('instructions', $agent->instructions),
            'model' => $request->get('model', $agent->model),
            ...$request->all(['avatar_emoji', 'plan_first', 'run_cost_cap_usd']),
        ]);

        return Response::structured($updateAgent->handle($this->person(), $agent, $data)->toArray());
    }
}
