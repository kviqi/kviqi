<?php

namespace App\Actions\Activity;

use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Notifications\DatabaseNotification;

class MarkActivityRead
{
    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Mark one of the person's lines read, as opening it does, and return it.
     *
     * @throws ModelNotFoundException when it is not theirs
     */
    public function handle(User $user, string $id): DatabaseNotification
    {
        $notification = $user->notifications()->findOrFail($id);

        if ($notification->read_at === null) {
            $notification->markAsRead();
            $this->broadcastUserChange->handle($user->id, NotifyActivity::SUBJECT);
        }

        return $notification;
    }
}
