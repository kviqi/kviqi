<?php

namespace App\Actions\Activity;

use App\Actions\Activity\Helpers\ActivityGroupLines;
use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class MarkActivityGroupRead
{
    public function __construct(
        private readonly ActivityGroupLines $activityGroupLines,
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Mark a For you row read, as opening it does: every line about its task. The row stays in the
     * list until the person marks it done.
     *
     * @throws ModelNotFoundException when the line is not theirs
     */
    public function handle(User $user, string $id): void
    {
        $marked = $this->activityGroupLines->handle($user, $id)
            ->whereNull('archived_at')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($marked > 0) {
            $this->broadcastUserChange->handle($user->id, NotifyActivity::SUBJECT);
        }
    }
}
