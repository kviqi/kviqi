<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentRuntime\ListOwnRuntimes;
use App\Models\AiAgent;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_runtimes')]
#[Description('The machines and places, such as Cursor Cloud, your agents can run on: your own and the stack\'s shared ones, with the tools each has, their models, and the kinds of agent each can run. Pick one for create_agent or update_agent.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListRuntimes extends PersonalTool
{
    public function handle(ListOwnRuntimes $listOwnRuntimes): ResponseFactory
    {
        $this->authorize('viewAny', AiAgent::class);

        return Response::structured(['runtimes' => $listOwnRuntimes->handle($this->person())->toArray()]);
    }
}
