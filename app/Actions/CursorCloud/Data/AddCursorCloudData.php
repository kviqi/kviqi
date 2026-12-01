<?php

namespace App\Actions\CursorCloud\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A Cursor API key to run coding agents on Cursor Cloud with, for the person or, shared, for their stack. */
#[TypeScript]
class AddCursorCloudData extends Data
{
    public function __construct(
        public readonly string $api_key,
        public readonly bool $shared = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'api_key' => ['required', 'string', 'max:512'],
            'shared' => ['sometimes', 'boolean'],
        ];
    }
}
