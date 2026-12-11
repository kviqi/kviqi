<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\GitHub\GetGitHubApp as GetGitHubAppAction;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_github_app')]
#[Description('Stack admins only. The stack\'s kviqi GitHub App, which shared agents push and open pull requests as, and the GitHub accounts it is installed on. `app` is null when the stack has none: an admin makes one in the app, under Stack settings → GitHub.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld]
class GetGitHubApp extends AdminTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function handle(Request $request, GetGitHubAppAction $getGitHubApp): ResponseFactory
    {
        $this->authorize('manage-stack-github');

        return Response::structured(['app' => $getGitHubApp->handle($this->person())?->toArray()]);
    }
}
