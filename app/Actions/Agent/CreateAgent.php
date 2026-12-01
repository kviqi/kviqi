<?php

namespace App\Actions\Agent;

use App\Actions\Agent\Data\AgentData;
use App\Actions\Agent\Data\CreateAgentData;
use App\Actions\Agent\Helpers\EnsureAgentNameAvailable;
use App\Actions\Agent\Helpers\GenerateAgentPublicId;
use App\Actions\Agent\Helpers\ResolveAgentRuntime;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\User\Helpers\CreateSignInlessUser;
use App\Enums\UserKind;
use App\Models\AiAgent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateAgent
{
    public function __construct(
        private readonly EnsureAgentNameAvailable $ensureAgentNameAvailable,
        private readonly GenerateAgentPublicId $generateAgentPublicId,
        private readonly ResolveAgentRuntime $resolveAgentRuntime,
        private readonly BroadcastStackChange $broadcastStackChange,
        private readonly GetAgent $getAgent,
        private readonly CreateSignInlessUser $createSignInlessUser,
    ) {}

    /**
     * Create an agent and the non-login user that acts for it.
     *
     * @throws ValidationException when the name is taken, or the machine or tool is not available
     */
    public function handle(User $actor, CreateAgentData $data): AgentData
    {
        $stackId = (int) $actor->stack_id;

        $this->ensureAgentNameAvailable->handle($stackId, $data->name);
        $runtime = $this->resolveAgentRuntime->handle($actor, $data->runtime_public_id, $data->tool, $data->kind);

        $agent = DB::transaction(function () use ($actor, $runtime, $stackId, $data): AiAgent {
            $publicId = $this->generateAgentPublicId->handle();

            $user = $this->createSignInlessUser->handle(UserKind::Agent, $stackId, $data->name, $data->avatar_emoji, $publicId);

            return AiAgent::create([
                'public_id' => $publicId,
                'stack_id' => $stackId,
                'user_id' => $user->id,
                // A shared agent belongs to the stack, not to the admin who made it.
                'owner_user_id' => $runtime->is_shared ? null : $actor->id,
                'runtime_id' => $runtime->id,
                'tool' => $data->tool,
                'name' => $data->name,
                'kind' => $data->kind,
                'instructions' => $data->instructions,
                'tools' => $data->tools,
                'model' => $data->model,
                'active' => true,
                'plan_first' => $data->plan_first,
                'run_cost_cap_usd' => $data->run_cost_cap_usd,
            ]);
        });

        $this->broadcastStackChange->forStackId($stackId, 'agent', $agent->public_id);

        return $this->getAgent->handle($actor, $agent->refresh());
    }
}
