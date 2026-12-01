<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Stack\ListStackInvites;
use App\Actions\Stack\ListStackUsers;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_members')]
#[Description('Stack admins only. The people in your stack, with their roles, and the invites still waiting to be accepted.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListMembers extends AdminTool
{
    public function handle(ListStackUsers $listStackUsers, ListStackInvites $listStackInvites): ResponseFactory
    {
        $this->authorize('manage-stack-users');

        return Response::structured([
            'members' => $listStackUsers->handle($this->person())->toArray(),
            'invites' => $listStackInvites->handle($this->person())->toArray(),
        ]);
    }
}
