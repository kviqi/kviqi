<?php

namespace App\Actions\Conversation\Data;

use App\Actions\Shared\Helpers\EmojiRules;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An emoji to add to a message, or to take away when the person already reacted with it.
 */
#[TypeScript]
class ToggleMessageReactionData extends Data
{
    public function __construct(
        public readonly string $emoji,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'emoji' => ['required', ...EmojiRules::emoji('A reaction must be a single emoji.')],
        ];
    }
}
