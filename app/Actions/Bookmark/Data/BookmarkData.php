<?php

namespace App\Actions\Bookmark\Data;

use App\Enums\BookmarkKind;
use App\Enums\BookmarkTab;
use App\Enums\ContainerType;
use App\Enums\ConversationKind;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A bookmark at the top of the person's sidebar, with what the sidebar needs to draw it.
 */
#[TypeScript]
class BookmarkData extends Data
{
    /**
     * @param  string  $target_public_id  the container's, the sprint series' or the conversation's public id
     * @param  string  $name  the container's or the sprint series' name, or the conversation's title as the person sees it
     * @param  ContainerType|null  $container_type  for a container, or the opened sprint's for a sprint series; null for a conversation
     * @param  ConversationKind|null  $conversation_kind  for a conversation, null otherwise
     * @param  string|null  $avatar_emoji  the agent's picture, for a conversation with an agent that has one
     * @param  int|null  $unread_count  unread messages in a conversation, null otherwise
     * @param  BookmarkTab|null  $tab  the project tab the bookmark opens, null for the target's own page
     * @param  string|null  $container_public_id  the container the bookmark opens: the container itself, or a sprint series' latest sprint; null for a conversation
     */
    public function __construct(
        public readonly string $public_id,
        public readonly BookmarkKind $kind,
        public readonly string $target_public_id,
        public readonly string $name,
        public readonly ?ContainerType $container_type,
        public readonly ?ConversationKind $conversation_kind,
        public readonly ?string $avatar_emoji,
        public readonly ?int $unread_count,
        public readonly ?BookmarkTab $tab,
        public readonly ?string $container_public_id,
    ) {}
}
