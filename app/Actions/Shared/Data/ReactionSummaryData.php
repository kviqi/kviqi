<?php

namespace App\Actions\Shared\Data;

use App\Enums\ReactionEmoji;
use App\Models\ProjectNoteReaction;
use App\Models\TaskCommentReaction;
use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ReactionSummaryData extends Data
{
    public function __construct(
        public readonly ReactionEmoji $emoji,
        public readonly int $count,
        public readonly bool $reacted_by_me,
    ) {}

    /**
     * Each emoji's count, and whether `viewer` used it, for a task comment's or
     * a project note's reactions.
     *
     * @template TReaction of TaskCommentReaction|ProjectNoteReaction
     *
     * @param  Collection<int, TReaction>  $reactions
     * @return list<self>
     */
    public static function summarize(Collection $reactions, ?User $viewer): array
    {
        return array_values($reactions
            ->groupBy(fn (TaskCommentReaction|ProjectNoteReaction $reaction) => $reaction->emoji->value)
            ->map(fn (Collection $group): self => new self(
                emoji: $group->first()->emoji,
                count: $group->count(),
                reacted_by_me: $viewer !== null && $group->contains(
                    fn (TaskCommentReaction|ProjectNoteReaction $reaction): bool => (int) $reaction->user_id === (int) $viewer->id,
                ),
            ))
            ->sortBy(fn (self $summary) => $summary->emoji->value)
            ->all());
    }
}
