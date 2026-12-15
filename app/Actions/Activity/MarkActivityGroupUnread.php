<?php

namespace App\Actions\Activity;

use App\Actions\Activity\Helpers\ActivityGroupLines;
use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Notifications\DatabaseNotification;

class MarkActivityGroupUnread
{
    public function __construct(
        private readonly ActivityGroupLines $activityGroupLines,
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Mark a For you row new again, so the person comes back to it: its newest line becomes unread.
     *
     * @throws ModelNotFoundException when the line is not theirs
     */
    public function handle(User $user, string $id): void
    {
        $newest = $this->activityGroupLines->handle($user, $id)
            ->whereNull('archived_at')
            ->latest()
            ->first();

        if ($newest instanceof DatabaseNotification && $newest->read_at !== null) {
            $newest->markAsUnread();
            $this->broadcastUserChange->handle($user->id, NotifyActivity::SUBJECT);
        }
    }
}
