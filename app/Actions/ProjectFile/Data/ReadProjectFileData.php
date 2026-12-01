<?php

namespace App\Actions\ProjectFile\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Which parts of a file's text to read, by number; none for the start of it, or all of a short file. */
#[TypeScript]
class ReadProjectFileData extends Data
{
    public function __construct(
        public readonly ?int $from_chunk = null,
        public readonly ?int $to_chunk = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'from_chunk' => ['nullable', 'integer', 'min:1'],
            'to_chunk' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
