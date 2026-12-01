<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Standup\RunStandup as RunStandupAction;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('run_standup')]
#[Description('Start a new AI standup for you. It is written in the background: read it with get_standup in a minute.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class RunStandup extends PersonalTool
{
    public function handle(RunStandupAction $runStandup): ResponseFactory
    {
        $this->authorize('run-standup');

        return Response::structured($runStandup->handle($this->person())->toArray());
    }
}
