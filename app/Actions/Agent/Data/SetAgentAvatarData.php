<?php

namespace App\Actions\Agent\Data;

use App\Actions\Shared\Helpers\EmojiRules;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's picture: one emoji, or null to go back to its initial.
 */
#[TypeScript]
class SetAgentAvatarData extends Data
{
    public function __construct(
        public readonly ?string $avatar_emoji = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'avatar_emoji' => ['nullable', ...EmojiRules::emoji(EmojiRules::PICTURE_MESSAGE)],
        ];
    }
}
