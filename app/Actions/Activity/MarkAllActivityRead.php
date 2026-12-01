<?php

namespace App\Actions\Activity;

use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\User;

class MarkAllActivityRead
{
    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    public function handle(User $user): void
    {
        if ($user->unreadNotifications()->update(['read_at' => now()]) > 0) {
            $this->broadcastUserChange->handle($user->id, NotifyActivity::SUBJECT);
        }
    }
}
