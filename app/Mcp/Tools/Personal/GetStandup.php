<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Standup\GetStandupDashboard;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_standup')]
#[Description('Your latest AI standups: what happened and what is next. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetStandup extends PersonalTool
{
    public function handle(GetStandupDashboard $getStandupDashboard): ResponseFactory
    {
        $this->authorize('run-standup');

        return Response::structured($getStandupDashboard->handle($this->person())->toArray());
    }
}
