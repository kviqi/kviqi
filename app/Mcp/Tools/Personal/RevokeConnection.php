<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\AgentConnection\Helpers\FindConnectionGrantee;
use App\Actions\AgentConnection\RevokeConnection as RevokeConnectionAction;
use Illuminate\Auth\AuthenticationException;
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

#[Name('revoke_connection')]
#[Description('Take a connection away from an agent or a runtime. Its runs lose the tools from their next call. Stack admins, or the owner of the agent it is taken from.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class RevokeConnection extends AgentConnectionTool
{
    /** Agent owners may revoke too, so every member sees it, but a guest doesn't. */
    protected function registersForCaller(): bool
    {
        try {
            return $this->person()->hasStack();
        } catch (AuthenticationException) {
            return false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [...$this->connectionArgumentSchema($schema), ...$this->granteeSchema($schema)];
    }

    public function handle(Request $request, FindConnectionGrantee $findGrantee, RevokeConnectionAction $revokeConnection): ResponseFactory
    {
        $connection = $this->requestedConnection($request);
        $grantee = $findGrantee->handle($connection, $this->granteeData($request));
        $this->authorize('revoke-connection', [$connection, $grantee]);
        $revokeConnection->handle($connection, $grantee);

        return Response::structured(['revoked' => $connection->public_id, 'from' => $grantee->public_id]);
    }
}
