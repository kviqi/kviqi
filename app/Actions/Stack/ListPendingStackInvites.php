<?php

namespace App\Actions\Stack;

use App\Actions\Stack\Data\StackInviteData;
use App\Models\StackInvite;
use App\Models\User;
use Illuminate\Support\Collection;

class ListPendingStackInvites
{
    /**
     * @return Collection<int, StackInviteData>
     */
    public function handle(User $user): Collection
    {
        if (! $user->hasVerifiedEmail()) {
            return collect();
        }

        return StackInvite::query()
            ->with(['stack', 'inviter'])
            ->whereRaw('LOWER(email) = ?', [strtolower($user->email)])
            ->pending()
            ->orderBy('created_at')
            ->get()
            ->map(fn (StackInvite $invite): StackInviteData => StackInviteData::fromModel($invite));
    }
}
