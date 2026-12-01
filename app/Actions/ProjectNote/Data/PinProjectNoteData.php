<?php

namespace App\Actions\ProjectNote\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class PinProjectNoteData extends Data
{
    public function __construct(
        public readonly bool $pinned,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'pinned' => ['required', 'boolean'],
        ];
    }
}
