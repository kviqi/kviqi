<?php

namespace App\Actions\Stack;

use App\Actions\Stack\Data\StackInviteData;
use App\Models\StackInvite;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ListStackInvites
{
    /**
     * @return Collection<int, StackInviteData>
     */
    public function handle(User $admin): Collection
    {
        if (! $admin->hasStack() || ! $admin->isStackAdmin()) {
            throw ValidationException::withMessages([
                'stack' => ['Only stack administrators can view invitations.'],
            ]);
        }

        return StackInvite::query()
            ->with(['stack', 'inviter'])
            ->where('stack_id', $admin->stack_id)
            ->pending()
            ->orderBy('created_at')
            ->get()
            ->map(fn (StackInvite $invite): StackInviteData => StackInviteData::fromModel($invite));
    }
}
