<?php

namespace App\Actions\Bookmark;

use App\Actions\Bookmark\Data\BookmarkData;
use App\Actions\Bookmark\Helpers\BuildBookmarkData;
use App\Models\Bookmark;
use App\Models\Container;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class ListBookmarks
{
    public function __construct(
        private readonly BuildBookmarkData $buildBookmarkData,
    ) {}

    /**
     * The person's bookmarks in their stack, in their order, leaving out any whose target they can
     * no longer see.
     *
     * @param  list<int>|null  $awaitingApprovalIds  from `AiApproval::awaitingDecisionIdsFor($user)`, when the caller has read them already
     * @param  EloquentCollection<int, Container>|null  $sidebarContainers  from `LoadSidebarContainers`, when the caller has read them already
     * @return Collection<int, BookmarkData>
     */
    public function handle(User $user, ?array $awaitingApprovalIds = null, ?EloquentCollection $sidebarContainers = null): Collection
    {
        $bookmarks = Bookmark::query()
            ->ownedBy($user)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return $this->buildBookmarkData->handle($bookmarks, $user, $awaitingApprovalIds, $sidebarContainers);
    }
}
