<?php

namespace App\Actions\Stack;

use App\Actions\Stack\Data\StackUserData;
use App\Models\User;
use Illuminate\Support\Collection;

class ListStackUsers
{
    /**
     * Return the people and agents in the authenticated admin's stack, or only the people.
     * Connected tools are not listed. A guest only gets the people they share a project with.
     *
     * @return Collection<int, StackUserData>
     */
    public function handle(User $admin, bool $peopleOnly = false): Collection
    {
        return User::query()
            ->where('stack_id', $admin->stack_id)
            ->when($peopleOnly, fn ($query) => $query->people(), fn ($query) => $query->withoutIntegrations())
            ->knownTo($admin)
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => StackUserData::fromModel($user));
    }
}
