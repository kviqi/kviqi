<?php

namespace App\Actions\Activity;

use App\Actions\Activity\Data\RemindActivityGroupData;
use App\Actions\Activity\Helpers\ActivityGroupLines;
use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RemindActivityGroup
{
    public function __construct(
        private readonly ActivityGroupLines $activityGroupLines,
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Put a For you row off until a time: it waits under Later, then comes back to the inbox as new.
     * With no time it comes back now. Something new about its task brings it back sooner.
     *
     * @throws ModelNotFoundException when the line is not theirs
     */
    public function handle(User $user, string $id, RemindActivityGroupData $data): void
    {
        $lines = $this->activityGroupLines->handle($user, $id)->whereNull('archived_at');
        $remindAt = $data->remind_at === null ? null : Carbon::parse($data->remind_at);

        $updated = DB::transaction(function () use ($lines, $remindAt): int {
            $count = (clone $lines)->update(['remind_at' => $remindAt]);

            if ($remindAt !== null && $count > 0) {
                $newest = (clone $lines)->latest()->first();

                if ($newest instanceof DatabaseNotification) {
                    $newest->forceFill(['read_at' => null])->save();
                }
            }

            return $count;
        });

        if ($updated > 0) {
            $this->broadcastUserChange->handle($user->id, NotifyActivity::SUBJECT);
        }
    }
}
