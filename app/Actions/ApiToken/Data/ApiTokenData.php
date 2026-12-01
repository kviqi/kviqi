<?php

namespace App\Actions\ApiToken\Data;

use Laravel\Sanctum\PersonalAccessToken;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Represents a personal API token (without the secret value). */
#[TypeScript]
class ApiTokenData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $last_used_at,
        public readonly ?string $expires_at,
        public readonly string $created_at,
    ) {}

    public static function fromModel(PersonalAccessToken $token): self
    {
        return new self(
            id: $token->id,
            name: $token->name,
            last_used_at: $token->last_used_at?->toIso8601String(),
            expires_at: $token->expires_at?->toIso8601String(),
            created_at: $token->created_at->toIso8601String(),
        );
    }
}
