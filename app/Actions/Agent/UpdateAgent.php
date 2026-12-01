<?php

namespace App\Actions\Agent;

use App\Actions\Agent\Data\AgentData;
use App\Actions\Agent\Data\UpdateAgentData;
use App\Actions\Agent\Helpers\EnsureAgentNameAvailable;
use App\Actions\Agent\Helpers\ResolveAgentRuntime;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\AiAgent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Optional;

class UpdateAgent
{
    public function __construct(
        private readonly EnsureAgentNameAvailable $ensureAgentNameAvailable,
        private readonly ResolveAgentRuntime $resolveAgentRuntime,
        private readonly BroadcastStackChange $broadcastStackChange,
        private readonly GetAgent $getAgent,
    ) {}

    /**
     * Update an agent and keep its user's name, and picture when sent, in step.
     *
     * A new name or picture shows wherever the agent does, so that change tells
     * the stack `agent_identity` rather than just `agent`.
     *
     * @throws ValidationException when the name is taken, or the machine or tool is not available
     */
    public function handle(User $actor, AiAgent $agent, UpdateAgentData $data): AgentData
    {
        $this->ensureAgentNameAvailable->handle($agent->stack_id, $data->name, $agent->id);

        $runtime = $this->resolveAgentRuntime->handle($actor, $data->runtime_public_id, $data->tool, $data->kind, $agent);

        $identityChanged = DB::transaction(function () use ($agent, $data, $runtime): bool {
            $agent->update([
                'name' => $data->name,
                'kind' => $data->kind,
                'active' => $data->active,
                'runtime_id' => $runtime->id,
                // Moving onto a shared machine shares the agent with the stack.
                ...($runtime->is_shared ? ['owner_user_id' => null] : []),
                'tool' => $data->tool,
                'instructions' => $data->instructions,
                'tools' => $data->tools ?? $agent->tools,
                'model' => $data->model,
                'plan_first' => $data->plan_first ?? $agent->plan_first,
                ...($data->run_cost_cap_usd instanceof Optional ? [] : ['run_cost_cap_usd' => $data->run_cost_cap_usd]),
            ]);

            $agentUser = $agent->user;
            $agentUser->forceFill([
                'name' => $data->name,
                ...($data->avatar_emoji instanceof Optional ? [] : ['avatar_emoji' => $data->avatar_emoji]),
            ]);
            $identityChanged = $agentUser->isDirty(['name', 'avatar_emoji']);
            $agentUser->save();

            return $identityChanged;
        });

        $this->broadcastStackChange->forStackId($agent->stack_id, $identityChanged ? 'agent_identity' : 'agent', $agent->public_id);

        return $this->getAgent->handle($actor, $agent->refresh());
    }
}
