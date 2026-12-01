<?php

namespace App\Actions\Conversation\Data;

use App\Actions\Shared\Helpers\EmojiRules;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tool to connect to a channel: the name its messages show, trimmed, and optionally an emoji
 * picture.
 */
#[TypeScript]
class ConnectChannelToolData extends Data
{
    public const int MAX_NAME_LENGTH = 80;

    public function __construct(
        public readonly string $name,
        public readonly ?string $avatar_emoji = null,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        if (is_string($properties['name'] ?? null)) {
            $properties['name'] = trim($properties['name']);
        }

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:'.self::MAX_NAME_LENGTH],
            'avatar_emoji' => ['nullable', ...EmojiRules::emoji(EmojiRules::PICTURE_MESSAGE)],
        ];
    }
}
