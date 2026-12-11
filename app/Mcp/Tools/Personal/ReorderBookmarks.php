<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Bookmark\Data\ReorderBookmarksData;
use App\Actions\Bookmark\ListBookmarks as ListBookmarksAction;
use App\Actions\Bookmark\ReorderBookmarks as ReorderBookmarksAction;
use App\Models\Bookmark;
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

#[Name('reorder_bookmarks')]
#[Description('Put your bookmarks in a new order. Bookmarks you leave out keep their order after the ones you list.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ReorderBookmarks extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'bookmarks' => $schema->array()->items($schema->string())->description('Bookmark ids, from list_bookmarks, in their new order.')->required(),
        ];
    }

    public function handle(Request $request, ReorderBookmarksAction $reorderBookmarks, ListBookmarksAction $listBookmarks): ResponseFactory
    {
        $this->authorize('reorder', Bookmark::class);

        $data = ReorderBookmarksData::validateAndCreate(['bookmark_public_ids' => $request->get('bookmarks')]);
        $reorderBookmarks->handle($this->person(), $data);

        return Response::structured(['bookmarks' => $listBookmarks->handle($this->person())->toArray()]);
    }
}
