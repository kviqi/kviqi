<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RenameChatData extends Data
{
    public const int MAX_TITLE_LENGTH = 120;

    public function __construct(
        public readonly string $title,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'title' => ['bail', 'required', 'string', 'max:'.self::MAX_TITLE_LENGTH],
        ];
    }
}
