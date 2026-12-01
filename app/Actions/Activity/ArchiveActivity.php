<?php

namespace App\Actions\Activity;

use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ArchiveActivity
{
    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Clear one of the person's lines from their list, marking it read. It stays in their archive.
     *
     * @throws ModelNotFoundException when it is not theirs
     */
    public function handle(User $user, string $id): void
    {
        $notification = $user->notifications()->findOrFail($id);

        if ($notification->archived_at !== null) {
            return;
        }

        $notification->forceFill([
            'archived_at' => now(),
            'read_at' => $notification->read_at ?? now(),
        ])->save();

        $this->broadcastUserChange->handle($user->id, NotifyActivity::SUBJECT);
    }
}
