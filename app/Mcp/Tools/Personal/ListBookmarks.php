<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Bookmark\ListBookmarks as ListBookmarksAction;
use App\Models\Bookmark;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_bookmarks')]
#[Description('Your bookmarks at the top of the sidebar, in their order: projects, sprints and lists (a project bookmark may open one of its tabs, given as `tab`), sprint series (opening their latest sprint) and conversations.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListBookmarks extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function handle(Request $request, ListBookmarksAction $listBookmarks): ResponseFactory
    {
        $this->authorize('viewAny', Bookmark::class);

        return Response::structured(['bookmarks' => $listBookmarks->handle($this->person())->toArray()]);
    }
}
