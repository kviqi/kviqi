<?php

namespace App\Http\Controllers\Web;

use App\Actions\Bookmark\AddBookmark;
use App\Actions\Bookmark\Data\AddBookmarkData;
use App\Actions\Bookmark\Data\ReorderBookmarksData;
use App\Actions\Bookmark\RemoveBookmark;
use App\Actions\Bookmark\ReorderBookmarks;
use App\Http\Controllers\Controller;
use App\Models\Bookmark;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The sidebar reads bookmarks from the shared `sidebar.bookmarks` prop, so these only redirect back.
 */
class BookmarkController extends Controller
{
    public function __construct(
        private readonly AddBookmark $addBookmark,
        private readonly RemoveBookmark $removeBookmark,
        private readonly ReorderBookmarks $reorderBookmarks,
    ) {}

    /** Bookmark a container (or one of a project's tabs), a sprint series or a conversation. */
    public function store(AddBookmarkData $data, Request $request): RedirectResponse
    {
        Gate::authorize('create', Bookmark::class);

        $this->addBookmark->handle($request->user(), $data);

        return redirect()->back();
    }

    /** Remove one of the person's bookmarks. */
    public function destroy(Bookmark $bookmark): RedirectResponse
    {
        Gate::authorize('delete', $bookmark);

        $this->removeBookmark->handle($bookmark);

        return redirect()->back();
    }

    /** Put the person's bookmarks in a new order. */
    public function reorder(ReorderBookmarksData $data, Request $request): RedirectResponse
    {
        Gate::authorize('reorder', Bookmark::class);

        $this->reorderBookmarks->handle($request->user(), $data);

        return redirect()->back();
    }
}
