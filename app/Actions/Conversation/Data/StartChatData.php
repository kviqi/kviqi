<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A new chat with one of the person's own agents, and optionally its first message.
 */
#[TypeScript]
class StartChatData extends Data
{
    public function __construct(
        public readonly string $agent_public_id,
        public readonly ?string $title = null,
        public readonly ?string $body = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'agent_public_id' => ['bail', 'required', 'string', 'max:32'],
            'title' => ['nullable', 'string', 'max:'.RenameChatData::MAX_TITLE_LENGTH],
            'body' => ['nullable', 'string', 'max:'.ReplyToConversationData::MAX_BODY_LENGTH],
        ];
    }
}
