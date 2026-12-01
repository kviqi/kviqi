<?php

namespace App\Actions\Activity;

use App\Actions\Activity\Data\ArchiveAllActivityData;
use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\User;

class ArchiveAllActivity
{
    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
    ) {}

    /**
     * Clear every line still in the person's list, or only people's or agents' lines, or only the
     * lines named, marking them read. They stay in the archive.
     */
    public function handle(User $user, ArchiveAllActivityData $data): void
    {
        $now = now();
        $query = fn () => $user->notifications()
            ->whereNull('archived_at')
            ->when($data->from_agent !== null, fn ($query) => $query->where('from_agent', $data->from_agent))
            ->when($data->ids !== null, fn ($query) => $query->whereIn('id', $data->ids));

        $query()->whereNull('read_at')->update(['read_at' => $now]);

        if ($query()->update(['archived_at' => $now]) > 0) {
            $this->broadcastUserChange->handle($user->id, NotifyActivity::SUBJECT);
        }
    }
}
