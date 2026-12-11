<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Bookmark\AddBookmark as AddBookmarkAction;
use App\Actions\Bookmark\Data\AddBookmarkData;
use App\Actions\Bookmark\Helpers\BuildBookmarkData;
use App\Enums\BookmarkKind;
use App\Enums\BookmarkTab;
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

#[Name('add_bookmark')]
#[Description('Bookmark a project, sprint or list, a sprint series or a conversation, after your other bookmarks. A project can be bookmarked once per tab, so the bookmark opens that tab. Bookmarking the same thing again returns the bookmark already there.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class AddBookmark extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'kind' => $schema->string()->enum(array_column(BookmarkKind::cases(), 'value'))->description('What to bookmark: a container (project, sprint or list), a sprint series or a conversation.')->required(),
            'target' => $schema->string()->description('The container, sprint series or conversation id.')->required(),
            'tab' => $schema->string()->enum(array_column(BookmarkTab::cases(), 'value'))->description('Projects only: the tab the bookmark opens. Leave out for the project\'s overview.'),
        ];
    }

    public function handle(Request $request, AddBookmarkAction $addBookmark, BuildBookmarkData $buildBookmarkData): ResponseFactory
    {
        $this->authorize('create', Bookmark::class);

        $data = AddBookmarkData::validateAndCreate([
            'kind' => $request->get('kind'),
            'target_public_id' => $request->get('target'),
            'tab' => $request->get('tab'),
        ]);

        $person = $this->person();

        return Response::structured($buildBookmarkData->dataOf($addBookmark->handle($person, $data), $person)->toArray());
    }
}
