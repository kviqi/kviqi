<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The new text of a person's own message.
 */
#[TypeScript]
class EditConversationMessageData extends Data
{
    public function __construct(
        public readonly string $body,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'body' => ['bail', 'required', 'string', 'max:'.ReplyToConversationData::MAX_BODY_LENGTH],
        ];
    }
}
