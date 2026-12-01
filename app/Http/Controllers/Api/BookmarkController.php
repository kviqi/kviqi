<?php

namespace App\Http\Controllers\Api;

use App\Actions\Bookmark\AddBookmark;
use App\Actions\Bookmark\Data\AddBookmarkData;
use App\Actions\Bookmark\Data\BookmarkData;
use App\Actions\Bookmark\Data\ReorderBookmarksData;
use App\Actions\Bookmark\Helpers\BuildBookmarkData;
use App\Actions\Bookmark\ListBookmarks;
use App\Actions\Bookmark\RemoveBookmark;
use App\Actions\Bookmark\ReorderBookmarks;
use App\Http\Controllers\Controller;
use App\Models\Bookmark;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class BookmarkController extends Controller
{
    public function __construct(
        private readonly ListBookmarks $listBookmarks,
        private readonly AddBookmark $addBookmark,
        private readonly RemoveBookmark $removeBookmark,
        private readonly ReorderBookmarks $reorderBookmarks,
        private readonly BuildBookmarkData $buildBookmarkData,
    ) {}

    /**
     * Return the authenticated user's bookmarks, in their order.
     *
     * @return Collection<int, BookmarkData>
     */
    public function index(Request $request): Collection
    {
        Gate::authorize('viewAny', Bookmark::class);

        return $this->listBookmarks->handle($request->user());
    }

    /** Bookmark a container (or one of a project's tabs), a sprint series or a conversation. Bookmarking it again returns the same bookmark. */
    public function store(AddBookmarkData $data, Request $request): BookmarkData
    {
        Gate::authorize('create', Bookmark::class);

        return $this->buildBookmarkData->dataOf($this->addBookmark->handle($request->user(), $data), $request->user());
    }

    /** Remove one of the person's bookmarks. */
    public function destroy(Bookmark $bookmark): Response
    {
        Gate::authorize('delete', $bookmark);

        $this->removeBookmark->handle($bookmark);

        return response()->noContent();
    }

    /**
     * Put the person's bookmarks in a new order and return them.
     *
     * @return Collection<int, BookmarkData>
     */
    public function reorder(ReorderBookmarksData $data, Request $request): Collection
    {
        Gate::authorize('reorder', Bookmark::class);

        $this->reorderBookmarks->handle($request->user(), $data);

        return $this->listBookmarks->handle($request->user());
    }
}
