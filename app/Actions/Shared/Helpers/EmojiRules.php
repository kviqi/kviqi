<?php

namespace App\Actions\Shared\Helpers;

use Closure;

/**
 * The validation rules for one emoji, shared by every input that takes one: an agent's
 * `avatar_emoji` and a reaction to a conversation message.
 */
class EmojiRules
{
    /** Columns that hold an emoji hold at most this many bytes. */
    public const int MAX_BYTES = 32;

    /** What an agent's picture says when it is not one emoji. */
    public const string PICTURE_MESSAGE = 'The picture must be a single emoji.';

    /** One grapheme (an emoji with its modifiers and joiners) that starts with a pictograph or a flag letter. */
    private const string EMOJI_PATTERN = '/^(?=[\p{Extended_Pictographic}\p{Regional_Indicator}])\X\z/u';

    /**
     * A string that is one emoji. Callers add `required` or `nullable`.
     *
     * @return array<int, mixed>
     */
    public static function emoji(string $message = 'This must be a single emoji.'): array
    {
        return [
            'bail',
            'string',
            function (string $attribute, mixed $value, Closure $fail) use ($message): void {
                if (! is_string($value) || ! self::isEmoji($value)) {
                    $fail($message);
                }
            },
        ];
    }

    public static function isEmoji(string $value): bool
    {
        return strlen($value) <= self::MAX_BYTES && preg_match(self::EMOJI_PATTERN, $value) === 1;
    }
}
