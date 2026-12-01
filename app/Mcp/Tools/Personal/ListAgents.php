<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Agent\ListAgents as ListAgentsAction;
use App\Models\AiAgent;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_agents')]
#[Description('The AI agents you can see, with their ids, kind (general, coding or code review), and whether you can use them now. Assign one to a task with assign_task, or start one with start_agent_run.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListAgents extends PersonalTool
{
    public function handle(ListAgentsAction $listAgents): ResponseFactory
    {
        $this->authorize('viewAny', AiAgent::class);

        return Response::structured(['agents' => $listAgents->handle($this->person())->toArray()]);
    }
}
