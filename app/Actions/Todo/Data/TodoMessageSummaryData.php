<?php

namespace App\Actions\Todo\Data;

use App\Models\ConversationMessage;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The conversation message a todo was made from, so the todo can link back to it at
 * `/inbox/{conversation_public_id}?message={public_id}`.
 */
#[TypeScript]
class TodoMessageSummaryData extends Data
{
    /**
     * @param  string  $label  where the message is: the chat's title, else the author's name
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $conversation_public_id,
        public readonly string $label,
        public readonly string $author_name,
        public readonly string $body_excerpt,
    ) {}

    /**
     * @param  ConversationMessage  $message  with its `conversation` and `author` loaded
     */
    public static function fromModel(ConversationMessage $message): self
    {
        return new self(
            public_id: $message->public_id,
            conversation_public_id: $message->conversation->public_id,
            label: $message->conversation->title ?? $message->author->name,
            author_name: $message->author->name,
            body_excerpt: Str::limit(Str::squish($message->body), 117),
        );
    }
}
