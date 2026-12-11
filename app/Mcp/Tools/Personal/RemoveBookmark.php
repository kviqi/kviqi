<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Bookmark\RemoveBookmark as RemoveBookmarkAction;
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

#[Name('remove_bookmark')]
#[Description('Take one of your bookmarks off the sidebar. What it pointed at stays as it was.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class RemoveBookmark extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'bookmark' => $schema->string()->description('The bookmark id, from list_bookmarks.')->required(),
        ];
    }

    public function handle(Request $request, RemoveBookmarkAction $removeBookmark): ResponseFactory
    {
        $bookmark = $this->requested($request, Bookmark::class, 'bookmark');
        $this->authorize('delete', $bookmark);

        $removeBookmark->handle($bookmark);

        return Response::structured(['removed' => $bookmark->public_id]);
    }
}
