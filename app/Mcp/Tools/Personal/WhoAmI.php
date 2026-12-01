<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\User\GetMe;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('whoami')]
#[Description('Who you are signed in as in kviqi: name, email, role and stack.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class WhoAmI extends PersonalTool
{
    public function handle(GetMe $getMe): ResponseFactory
    {
        return Response::structured($getMe->handle($this->person())->toArray());
    }
}
