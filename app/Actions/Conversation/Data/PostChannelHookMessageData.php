<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a connected tool posts to its channel, in the shape a Slack incoming webhook takes. Other
 * fields are ignored.
 */
#[TypeScript]
class PostChannelHookMessageData extends Data
{
    public function __construct(
        public readonly string $text,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'text' => ['bail', 'required', 'string', 'max:'.ReplyToConversationData::MAX_BODY_LENGTH],
        ];
    }
}
