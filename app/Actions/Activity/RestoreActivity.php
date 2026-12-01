<?php

namespace App\Actions\Activity;

use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class RestoreActivity
{
    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Put a line the person cleared back in their list. It stays read.
     *
     * @throws ModelNotFoundException when it is not theirs
     */
    public function handle(User $user, string $id): void
    {
        $notification = $user->notifications()->findOrFail($id);

        if ($notification->archived_at === null) {
            return;
        }

        $notification->forceFill(['archived_at' => null])->save();

        $this->broadcastUserChange->handle($user->id, NotifyActivity::SUBJECT);
    }
}
