<?php

namespace App\Http\Controllers\Api;

use App\Actions\AgentQuestion\Data\StartAgentWorkData;
use App\Actions\AgentQuestion\StartAgentWork;
use App\Actions\AgentRun\CancelAgentRun;
use App\Actions\AgentRun\CreateAgentRun;
use App\Actions\AgentRun\Data\AgentRunData;
use App\Actions\AgentRun\Data\AgentRunEventData;
use App\Actions\AgentRun\Data\CreateAgentRunData;
use App\Actions\AgentRun\GetAgentRun;
use App\Actions\AgentRun\ListAgentRunEvents;
use App\Actions\AgentRun\ListTaskAgentRuns;
use App\Http\Controllers\Controller;
use App\Models\AiRun;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class AgentRunController extends Controller
{
    public function __construct(
        private readonly ListTaskAgentRuns $listTaskAgentRuns,
        private readonly CreateAgentRun $createAgentRun,
        private readonly ListAgentRunEvents $listAgentRunEvents,
        private readonly CancelAgentRun $cancelAgentRun,
        private readonly GetAgentRun $getAgentRun,
        private readonly StartAgentWork $startAgentWork,
    ) {}

    /**
     * Return the runs on a task. A guest, who doesn't see agent runs, gets none.
     *
     * @return Collection<int, AgentRunData>
     */
    public function index(Task $task, Request $request): Collection
    {
        Gate::authorize('view', $task);

        if (! $request->user()->seesAgentRuns()) {
            return collect();
        }

        return $this->listTaskAgentRuns->handle($task);
    }

    /** Queue a run of an agent on a task. */
    public function store(CreateAgentRunData $data, Task $task, Request $request): AgentRunData
    {
        Gate::authorize('view', $task);

        return $this->getAgentRun->handle($this->createAgentRun->handle($request->user(), $task, $data));
    }

    /** Start the work an agent planned on a task with the person. */
    public function startWork(StartAgentWorkData $data, Task $task, Request $request): AgentRunData
    {
        Gate::authorize('view', $task);

        return $this->getAgentRun->handle($this->startAgentWork->handle($request->user(), $task, $data));
    }

    /** Return a single run. */
    public function show(AiRun $run): AgentRunData
    {
        Gate::authorize('view', $run);

        return $this->getAgentRun->handle($run);
    }

    /**
     * Return a run's timeline.
     *
     * @return Collection<int, AgentRunEventData>
     */
    public function events(AiRun $run): Collection
    {
        Gate::authorize('view', $run);

        return $this->listAgentRunEvents->handle($run);
    }

    /** Cancel a run. */
    public function cancel(AiRun $run): AgentRunData
    {
        Gate::authorize('cancel', $run);

        return $this->getAgentRun->handle($this->cancelAgentRun->handle($run));
    }
}
