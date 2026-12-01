<?php

namespace App\Policies;

use App\Models\Bookmark;
use App\Models\User;

class BookmarkPolicy
{
    /**
     * A stack member may list their bookmarks.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasStack();
    }

    /**
     * A stack member may bookmark what they can see; the action checks the target.
     */
    public function create(User $user): bool
    {
        return $user->hasStack();
    }

    /**
     * A stack member may reorder their own bookmarks; the action reads only theirs.
     */
    public function reorder(User $user): bool
    {
        return $user->hasStack();
    }

    /**
     * Only the owner may remove a bookmark.
     */
    public function delete(User $user, Bookmark $bookmark): bool
    {
        return (int) $bookmark->user_id === (int) $user->id;
    }
}
