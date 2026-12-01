<?php

namespace App\Actions\Conversation\Data;

use App\Models\ConversationMessage;
use Spatie\LaravelData\Data;

/**
 * A message as an agent reads it back with `read_conversation`: who wrote it and what it says. A
 * connected tool's messages say so in their author, as in the run's thread.
 */
class ConversationHistoryMessageData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $author,
        public readonly string $body,
        public readonly string $created_at,
    ) {}

    /**
     * @param  ConversationMessage  $message  with its `author` loaded
     */
    public static function fromModel(ConversationMessage $message): self
    {
        return new self(
            public_id: $message->public_id,
            author: $message->author->nameForAgents(),
            body: $message->body,
            created_at: $message->created_at->toIso8601String(),
        );
    }
}
