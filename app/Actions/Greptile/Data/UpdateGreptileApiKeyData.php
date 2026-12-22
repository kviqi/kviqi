<?php

namespace App\Actions\Greptile\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class UpdateGreptileApiKeyData extends Data
{
    public function __construct(
        public readonly string $api_key,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'api_key' => ['required', 'string', 'max:255', 'regex:/^\S+$/'],
        ];
    }
}
