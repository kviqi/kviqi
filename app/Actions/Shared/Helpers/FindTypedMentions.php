<?php

namespace App\Actions\Shared\Helpers;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Finds the users typed as `@Name` in a text, among the candidates given. Used by task comments
 * and by conversations.
 */
class FindTypedMentions
{
    /**
     * At each `@`, the longest name that the text continues with wins, so `@Ann Lee what do you
     * think?` finds Ann Lee, not Ann. An `@` inside a word, like an email address, is not a
     * mention, and a name two candidates share is skipped because it can't tell them apart.
     *
     * @param  Collection<int, User>  $candidates
     * @return list<User>
     */
    public function handle(string $body, Collection $candidates): array
    {
        $usersByName = $candidates
            ->filter(fn (User $user): bool => $user->name !== '')
            ->groupBy(fn (User $user): string => mb_strtolower($user->name));

        if ($usersByName->isEmpty()) {
            return [];
        }

        $names = $usersByName->keys()
            ->sortByDesc(fn (string $name): int => mb_strlen($name))
            ->map(fn (string $name): string => preg_quote($name, '/'))
            ->implode('|');

        preg_match_all('/(?<![\p{L}\p{N}._%+-])@('.$names.')(?![\p{L}\p{N}])/iu', $body, $matches);

        return array_values(collect($matches[1])
            ->map(fn (string $name): Collection => $usersByName->get(mb_strtolower($name), collect()))
            ->filter(fn (Collection $users): bool => $users->count() === 1)
            ->map(fn (Collection $users): User => $users->first())
            ->all());
    }
}
