<?php

namespace App\Http\Controllers\Api;

use App\Actions\Agent\CreateAgent;
use App\Actions\Agent\Data\AgentData;
use App\Actions\Agent\Data\CreateAgentData;
use App\Actions\Agent\Data\SetAgentAvatarData;
use App\Actions\Agent\Data\UpdateAgentData;
use App\Actions\Agent\DeleteAgent;
use App\Actions\Agent\GetAgent;
use App\Actions\Agent\ListAgents;
use App\Actions\Agent\SetAgentAvatar;
use App\Actions\Agent\UpdateAgent;
use App\Actions\AgentRun\Data\AgentRunSummaryData;
use App\Actions\AgentRun\ListAgentRuns;
use App\Http\Controllers\Controller;
use App\Models\AiAgent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class AgentController extends Controller
{
    public function __construct(
        private readonly ListAgents $listAgents,
        private readonly GetAgent $getAgent,
        private readonly ListAgentRuns $listAgentRuns,
        private readonly CreateAgent $createAgent,
        private readonly UpdateAgent $updateAgent,
        private readonly SetAgentAvatar $setAgentAvatar,
        private readonly DeleteAgent $deleteAgent,
    ) {}

    /**
     * Return all agents.
     *
     * @return Collection<int, AgentData>
     */
    public function index(Request $request): Collection
    {
        Gate::authorize('viewAny', AiAgent::class);

        return $this->listAgents->handle($request->user());
    }

    /** Return one agent. */
    public function show(AiAgent $agent, Request $request): AgentData
    {
        Gate::authorize('view', $agent);

        return $this->getAgent->handle($request->user(), $agent);
    }

    /**
     * Return the agent's latest runs the person may see.
     *
     * @return Collection<int, AgentRunSummaryData>
     */
    public function runs(AiAgent $agent, Request $request): Collection
    {
        Gate::authorize('view', $agent);

        return $this->listAgentRuns->handle($request->user(), $agent);
    }

    /** Create a new agent. */
    public function store(CreateAgentData $data, Request $request): AgentData
    {
        Gate::authorize('create', AiAgent::class);

        return $this->createAgent->handle($request->user(), $data);
    }

    /** Update an existing agent. */
    public function update(UpdateAgentData $data, AiAgent $agent, Request $request): AgentData
    {
        Gate::authorize('update', $agent);

        return $this->updateAgent->handle($request->user(), $agent, $data);
    }

    /** Set or clear an agent's emoji picture. */
    public function updateAvatar(SetAgentAvatarData $data, AiAgent $agent, Request $request): AgentData
    {
        Gate::authorize('update', $agent);

        $this->setAgentAvatar->handle($agent, $data);

        return $this->getAgent->handle($request->user(), $agent);
    }

    /** Delete an agent. */
    public function destroy(AiAgent $agent): Response
    {
        Gate::authorize('delete', $agent);

        $this->deleteAgent->handle($agent);

        return response()->noContent();
    }
}
