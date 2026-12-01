<?php

namespace App\Http\Controllers\Web;

use App\Actions\AgentLane\Data\SaveAgentLaneRuleData;
use App\Actions\AgentLane\SaveAgentLaneRule;
use App\Http\Controllers\Controller;
use App\Models\AiAgent;
use App\Models\Container;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class AgentLaneController extends Controller
{
    public function __construct(
        private readonly SaveAgentLaneRule $saveAgentLaneRule,
    ) {}

    /** Set how an agent works the container's board. Stack admins only. */
    public function update(SaveAgentLaneRuleData $data, Container $container, AiAgent $agent): RedirectResponse
    {
        Gate::authorize('manageAgentLanes', $container);

        $this->saveAgentLaneRule->handle($container, $agent, $data);

        return redirect()->back();
    }
}
