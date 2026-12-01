<?php

namespace App\Actions\Bookmark;

use App\Actions\Realtime\BroadcastUserChange;
use App\Models\Bookmark;

class RemoveBookmark
{
    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Take a bookmark off the person's sidebar. The target stays as it was.
     */
    public function handle(Bookmark $bookmark): void
    {
        $userId = (int) $bookmark->user_id;
        $publicId = $bookmark->public_id;

        $bookmark->delete();

        $this->broadcastUserChange->handle($userId, 'bookmark', $publicId);
    }
}
