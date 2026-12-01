<?php

namespace App\Http\Controllers\Web;

use App\Actions\Agent\CreateAgent;
use App\Actions\Agent\Data\CreateAgentData;
use App\Actions\Agent\Data\SetAgentAvatarData;
use App\Actions\Agent\Data\UpdateAgentData;
use App\Actions\Agent\DeleteAgent;
use App\Actions\Agent\GetAgent;
use App\Actions\Agent\ListAgents;
use App\Actions\Agent\SetAgentAvatar;
use App\Actions\Agent\UpdateAgent;
use App\Actions\AgentRun\ListAgentRuns;
use App\Actions\AgentRuntime\ListOwnRuntimes;
use App\Actions\PersonalityPreset\ListPersonalityPresets;
use App\Actions\Routine\ListRoutines;
use App\Actions\Skill\ListSkills;
use App\Http\Controllers\Controller;
use App\Models\AiAgent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AgentController extends Controller
{
    public function __construct(
        private readonly ListAgents $listAgents,
        private readonly GetAgent $getAgent,
        private readonly ListAgentRuns $listAgentRuns,
        private readonly ListOwnRuntimes $listOwnRuntimes,
        private readonly CreateAgent $createAgent,
        private readonly UpdateAgent $updateAgent,
        private readonly SetAgentAvatar $setAgentAvatar,
        private readonly DeleteAgent $deleteAgent,
        private readonly ListSkills $listSkills,
        private readonly ListPersonalityPresets $listPersonalityPresets,
        private readonly ListRoutines $listRoutines,
    ) {}

    /** Render the agents page. */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AiAgent::class);

        return Inertia::render('agents/index', [
            'agents' => fn () => $this->listAgents->handle($request->user()),
            'runtimes' => fn () => $this->listOwnRuntimes->handle($request->user()),
            'personality_presets' => fn () => $this->listPersonalityPresets->handle($request->user()),
        ]);
    }

    /** Render one agent's page: the agent, its latest runs, how many routines use it (the list loads with its tab), and what its edit dialog needs. */
    public function show(AiAgent $agent, Request $request): Response
    {
        Gate::authorize('view', $agent);

        return Inertia::render('agents/show', [
            'agents' => fn () => $this->listAgents->handle($request->user()),
            'agent' => fn () => $this->getAgent->handle($request->user(), $agent),
            'runs' => fn () => $this->listAgentRuns->handle($request->user(), $agent),
            'routine_count' => fn () => $this->listRoutines->countForAgent($request->user(), (int) $agent->id),
            'routines' => Inertia::optional(fn () => $this->listRoutines->forAgent($request->user(), (int) $agent->id)),
            'skills' => fn () => $this->listSkills->forAgent($agent, $request->user()),
            'runtimes' => fn () => $this->listOwnRuntimes->handle($request->user()),
            'personality_presets' => fn () => $this->listPersonalityPresets->handle($request->user()),
        ]);
    }

    /** Create a new agent. */
    public function store(CreateAgentData $data, Request $request): RedirectResponse
    {
        Gate::authorize('create', AiAgent::class);

        $this->createAgent->handle($request->user(), $data);

        return redirect()->back();
    }

    /** Update an existing agent. */
    public function update(UpdateAgentData $data, AiAgent $agent, Request $request): RedirectResponse
    {
        Gate::authorize('update', $agent);

        $this->updateAgent->handle($request->user(), $agent, $data);

        return redirect()->back();
    }

    /** Set or clear an agent's emoji picture. */
    public function updateAvatar(SetAgentAvatarData $data, AiAgent $agent): RedirectResponse
    {
        Gate::authorize('update', $agent);

        $this->setAgentAvatar->handle($agent, $data);

        return redirect()->back();
    }

    /** Delete an agent, then show the agents list (its own page is gone). */
    public function destroy(AiAgent $agent): RedirectResponse
    {
        Gate::authorize('delete', $agent);

        $this->deleteAgent->handle($agent);

        return to_route('agents.index');
    }
}
