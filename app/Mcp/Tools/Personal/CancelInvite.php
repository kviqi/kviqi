<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Stack\CancelStackInvite;
use App\Models\StackInvite;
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

#[Name('cancel_invite')]
#[Description('Stack admins only. Cancel an invite that has not been accepted yet, so its link stops working. '.self::CONFIRM_FIRST_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class CancelInvite extends AdminTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'invite' => $schema->string()->description('The invite id, from list_members.')->required(),
        ];
    }

    public function handle(Request $request, CancelStackInvite $cancelStackInvite): ResponseFactory
    {
        $this->authorize('manage-stack-users');

        $invite = $this->requested($request, StackInvite::class, 'invite');
        $cancelStackInvite->handle($this->person(), $invite);

        return Response::structured(['cancelled' => $request->get('invite')]);
    }
}
