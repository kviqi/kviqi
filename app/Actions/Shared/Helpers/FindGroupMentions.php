<?php

namespace App\Actions\Shared\Helpers;

use App\Enums\GroupMention;

/**
 * Finds the group tags, like `@everyone`, typed in a text. Like a person's tag, an `@` inside a
 * word, as in an email address, does not count, and neither does a longer word such as
 * `@everyones`. A hyphen or underscore still counts, so `@everyone-team` is `@everyone`, the
 * same way `@Ann` counts inside `@Ann-Marie`.
 */
class FindGroupMentions
{
    /**
     * @return list<GroupMention>
     */
    public function handle(string $body): array
    {
        if (! str_contains($body, '@')) {
            return [];
        }

        $names = implode('|', array_map(fn (GroupMention $group): string => $group->value, GroupMention::cases()));

        preg_match_all('/(?<![\p{L}\p{N}._%+-])@('.$names.')(?![\p{L}\p{N}])/iu', $body, $matches);

        $groups = [];

        foreach ($matches[1] as $name) {
            $group = GroupMention::from(mb_strtolower($name));
            $groups[$group->value] = $group;
        }

        return array_values($groups);
    }
}
