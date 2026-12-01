<?php

namespace App\Actions\StatusSet;

use App\Actions\StatusSet\Data\StatusSetData;
use App\Models\StatusSet;
use App\Models\User;
use Illuminate\Support\Collection;

class ListStatusSets
{
    /**
     * Return all status sets with their statuses in the user's stack, ordered by name.
     *
     * Containers are loaded only for the status-sets page. Sidebar callers keep key and name.
     *
     * @return Collection<int, StatusSetData>
     */
    public function handle(User $user, bool $withContainers = false): Collection
    {
        return StatusSet::with([
            'statuses' => fn ($query) => $query->orderBy('sort_order'),
            ...($withContainers ? ['containers' => fn ($query) => $query->orderBy('name')] : []),
        ])
            ->when(! $user->is_admin, fn ($query) => $query->where('stack_id', $user->stack_id))
            ->orderBy('name')
            ->get()
            ->map(fn (StatusSet $set) => StatusSetData::fromModel($set));
    }
}
