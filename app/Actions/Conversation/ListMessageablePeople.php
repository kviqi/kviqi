<?php

namespace App\Actions\Conversation;

use App\Actions\Stack\Data\StackUserData;
use App\Models\User;
use Illuminate\Support\Collection;

class ListMessageablePeople
{
    /**
     * How many people the pickers list.
     */
    public const int LIMIT = 500;

    /**
     * The other people in the person's stack, by name, to message directly or add to a chat or
     * channel. Agents and connected tools are not people, so they are left out.
     *
     * @return Collection<int, StackUserData>
     */
    public function handle(User $person): Collection
    {
        return User::query()
            ->where('stack_id', $person->stack_id)
            ->people()
            ->knownTo($person)
            ->whereKeyNot($person->id)
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'email', 'stack_role'])
            ->map(fn (User $user): StackUserData => StackUserData::fromModel($user))
            ->values()
            ->toBase();
    }
}
