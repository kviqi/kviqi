<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Stack\Data\InviteStackUserData;
use App\Actions\Stack\InviteStackUser;
use App\Enums\StackRole;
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

#[Name('invite_member')]
#[Description('Stack admins only. Invite someone to your stack by email, as a member or an admin. They get an email.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class InviteMember extends AdminTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'email' => $schema->string()->required(),
            'stack_role' => $schema->string()->enum(StackRole::values())->description('Defaults to member. A guest sees only the projects they are added to.'),
        ];
    }

    public function handle(Request $request, InviteStackUser $inviteStackUser): ResponseFactory
    {
        $this->authorize('manage-stack-users');

        $data = InviteStackUserData::validateAndCreate([
            'email' => $request->get('email'),
            'stack_role' => $request->get('stack_role', 'member'),
        ]);

        return Response::structured($inviteStackUser->handle($this->person(), $data)->toArray());
    }
}
