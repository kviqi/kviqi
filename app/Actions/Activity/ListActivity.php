<?php

namespace App\Actions\Activity;

use App\Actions\Activity\Data\ActivityData;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

class ListActivity
{
    /** How many of the newest lines the list shows. */
    public const int LIMIT = 50;

    /**
     * The person's newest lines: the ones they have not cleared, or with `$archived` the ones they have.
     *
     * @param  bool|null  $fromAgent  true for only lines agents caused, false for only people's, null for both
     * @return Collection<int, ActivityData>
     */
    public function handle(User $user, bool $archived = false, ?bool $fromAgent = null): Collection
    {
        return $user->notifications()
            ->when(
                $archived,
                fn ($query) => $query->whereNotNull('archived_at'),
                fn ($query) => $query->whereNull('archived_at'),
            )
            ->when($fromAgent !== null, fn ($query) => $query->where('from_agent', $fromAgent))
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (DatabaseNotification $notification): ActivityData => ActivityData::fromModel($notification));
    }
}
