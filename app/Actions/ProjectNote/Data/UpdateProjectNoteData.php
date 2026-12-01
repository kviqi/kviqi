<?php

namespace App\Actions\ProjectNote\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class UpdateProjectNoteData extends Data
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
            'body' => ['bail', 'required', 'string', 'max:'.CreateProjectNoteData::MAX_BODY_LENGTH],
        ];
    }
}
