<?php

namespace App\Actions\ProjectNote\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CreateProjectNoteData extends Data
{
    /** A note is short: what everyone should see, not a document. */
    public const int MAX_BODY_LENGTH = 5000;

    public function __construct(
        public readonly string $body,
        /** Put it at the top of the board. */
        public readonly bool $pinned = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'body' => ['bail', 'required', 'string', 'max:'.self::MAX_BODY_LENGTH],
            'pinned' => ['sometimes', 'boolean'],
        ];
    }
}
