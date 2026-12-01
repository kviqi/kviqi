<?php

namespace App\Actions\ApiToken\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Input payload for creating a personal API token. */
#[TypeScript]
class CreateApiTokenData extends Data
{
    public function __construct(
        public readonly string $name,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255'],
        ];
    }
}
