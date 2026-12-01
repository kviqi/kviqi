<?php

namespace App\Actions\TaskComment\Data;

use App\Actions\Shared\Data\ReactionSummaryData;
use App\Enums\TaskCommentAgentKind;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TaskCommentData extends Data
{
    /**
     * @param  list<TaskCommentMentionData>  $mentions
     * @param  list<ReactionSummaryData>  $reactions
     * @param  list<TaskCommentData>  $replies
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $body,
        public readonly TaskCommentAuthorData $author,
        public readonly ?string $parent_public_id,
        public readonly ?string $edited_at,
        public readonly string $created_at,
        public readonly array $mentions,
        public readonly array $reactions,
        public readonly array $replies,
        public readonly int $replies_count,
        public readonly ?TaskCommentAgentKind $agent_kind = null,
    ) {}

    /**
     * @param  Collection<int, TaskComment>|null  $preloadedReplies
     */
    public static function fromModel(TaskComment $comment, ?User $viewer = null, ?Collection $preloadedReplies = null): self
    {
        $comment->loadMissing(['user', 'parent', 'mentions.mentionedUser', 'reactions']);

        $replies = $preloadedReplies
            ?? $comment->replies()
                ->with(['user', 'parent', 'mentions.mentionedUser', 'reactions'])
                ->orderBy('created_at')
                ->get();

        return new self(
            public_id: $comment->public_id,
            body: $comment->body,
            author: TaskCommentAuthorData::fromModel($comment->user),
            parent_public_id: $comment->parent?->public_id,
            edited_at: $comment->edited_at?->toIso8601String(),
            created_at: $comment->created_at->toIso8601String(),
            mentions: $comment->mentions
                ->map(fn ($mention) => TaskCommentMentionData::fromModel($mention->mentionedUser))
                ->values()
                ->all(),
            reactions: ReactionSummaryData::summarize($comment->reactions, $viewer),
            replies: $replies
                ->map(fn (TaskComment $reply) => self::fromModel($reply, $viewer, collect()))
                ->values()
                ->all(),
            replies_count: $replies->count(),
            agent_kind: $comment->agent_kind,
        );
    }
}
