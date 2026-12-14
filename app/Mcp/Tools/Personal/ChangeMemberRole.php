<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Stack\ChangeStackUserRole;
use App\Actions\Stack\Data\ChangeStackUserRoleData;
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

#[Name('change_member_role')]
#[Description('Stack admins only. Make someone in your stack an admin or a member. The last admin can\'t be made a member.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ChangeMemberRole extends AdminTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'email' => $schema->string()->description('Their email, from list_members.')->required(),
            'stack_role' => $schema->string()->enum(StackRole::values())->description('A guest sees only the projects they are added to.')->required(),
        ];
    }

    public function handle(Request $request, ChangeStackUserRole $changeStackUserRole): ResponseFactory
    {
        $this->authorize('manage-stack-users');

        $member = $changeStackUserRole->handle($this->person(), ChangeStackUserRoleData::validateAndCreate([
            'email' => $request->get('email'),
            'stack_role' => $request->get('stack_role'),
        ]));

        return Response::structured($member->toArray());
    }
}
