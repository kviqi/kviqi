<?php

namespace App\Actions\Conversation;

use App\Models\ConversationMessageReaction;
use App\Models\User;

class ListQuickReactions
{
    /**
     * How many emoji the quick bar shows.
     */
    public const int COUNT = 6;

    /**
     * How far back "most used" looks.
     */
    public const int DAYS = 90;

    /**
     * What tops the quick bar up when the person has used fewer emoji than it shows.
     *
     * @var list<string>
     */
    public const array DEFAULTS = ['👍', '❤️', '😂', '🎉', '👀', '✅'];

    /**
     * The person's quick reactions: their most used emoji on messages in the last 90 days, most
     * used first and the latest used first among equals, topped up from the defaults. It reads
     * their reactions on the (user_id, created_at) index. Reactions taken away no longer count.
     *
     * @return list<string>
     */
    public function handle(User $user): array
    {
        $mostUsed = ConversationMessageReaction::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays(self::DAYS))
            ->groupBy('emoji')
            ->orderByRaw('count(*) desc')
            ->orderByRaw('max(id) desc')
            ->limit(self::COUNT)
            ->pluck('emoji')
            ->map(fn (mixed $emoji): string => (string) $emoji)
            ->all();

        return array_slice(array_values(array_unique([...$mostUsed, ...self::DEFAULTS])), 0, self::COUNT);
    }
}
