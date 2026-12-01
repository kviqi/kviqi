<?php

namespace App\Actions\GitHub\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class UpdateGitHubTokenData extends Data
{
    public function __construct(
        public readonly string $token,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'token' => ['required', 'string', 'max:255', 'regex:/^\S+$/'],
        ];
    }
}
