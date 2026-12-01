<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Stack\Data\RemoveStackUserData;
use App\Actions\Stack\RemoveStackUser;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('remove_member')]
#[Description('Stack admins only. Remove someone from your stack. They are signed out everywhere, their own machines and personal agents stop, and they come off their projects and tasks. What they wrote stays. '.self::CONFIRM_FIRST_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class RemoveMember extends AdminTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'email' => $schema->string()->description('Their email, from list_members.')->required(),
        ];
    }

    public function handle(Request $request, RemoveStackUser $removeStackUser): ResponseFactory
    {
        $this->authorize('manage-stack-users');

        $removeStackUser->handle($this->person(), RemoveStackUserData::validateAndCreate([
            'email' => $request->get('email'),
        ]));

        return Response::structured(['removed' => $request->get('email')]);
    }
}
