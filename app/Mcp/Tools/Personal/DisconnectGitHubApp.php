<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\GitHub\DisconnectGitHubApp as DisconnectGitHubAppAction;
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

#[Name('disconnect_github_app')]
#[Description('Stack admins only. Forget the stack\'s kviqi GitHub App and its key, so shared agents use their machine\'s own GitHub login again. The app stays on GitHub until someone deletes it there. '.self::CONFIRM_FIRST_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent]
#[IsOpenWorld(false)]
class DisconnectGitHubApp extends AdminTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function handle(Request $request, DisconnectGitHubAppAction $disconnectGitHubApp): ResponseFactory
    {
        $this->authorize('manage-stack-github');

        $disconnectGitHubApp->handle($this->person());

        return Response::structured(['disconnected' => true]);
    }
}
