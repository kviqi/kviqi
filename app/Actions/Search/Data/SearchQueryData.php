<?php

namespace App\Actions\Search\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SearchQueryData extends Data
{
    public function __construct(
        public readonly ?string $q = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'q' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
