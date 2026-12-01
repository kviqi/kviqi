<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ReplyToConversationData extends Data
{
    public const int MAX_BODY_LENGTH = 10000;

    public function __construct(
        public readonly string $body,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'body' => ['bail', 'required', 'string', 'max:'.self::MAX_BODY_LENGTH],
        ];
    }
}
