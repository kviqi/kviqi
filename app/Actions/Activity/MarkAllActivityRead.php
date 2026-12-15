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
        $now = now();

        $marked = $user->unreadNotifications()
            ->whereNull('archived_at')
            ->where(fn ($query) => $query->whereNull('remind_at')->orWhere('remind_at', '<=', $now))
            ->update(['read_at' => $now]);

        if ($marked > 0) {
            $this->broadcastUserChange->handle($user->id, NotifyActivity::SUBJECT);
        }
    }
}
