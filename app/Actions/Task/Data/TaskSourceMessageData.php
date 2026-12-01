<?php

namespace App\Actions\Task\Data;

use App\Enums\ConversationKind;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chat message a task was made from, shown as "From a chat" only to people in that
 * conversation. `conversation_title` is null for a direct conversation.
 */
#[TypeScript]
class TaskSourceMessageData extends Data
{
    public function __construct(
        public readonly string $conversation_public_id,
        public readonly string $message_public_id,
        public readonly ?string $conversation_title,
        public readonly ConversationKind $conversation_kind,
    ) {}
}
