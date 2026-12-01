<?php

namespace App\Actions\ApiToken\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Input payload for credential-based token issuance (request body only).
 * `password` is the plaintext credential sent by the client — never stored or returned.
 */
#[TypeScript]
class IssueApiTokenData extends Data
{
    public function __construct(
        public readonly string $email,
        public readonly string $password,
        public readonly string $device_name,
        public readonly ?string $two_factor_code = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'email' => ['bail', 'required', 'email'],
            'password' => ['bail', 'required', 'string'],
            'device_name' => ['bail', 'required', 'string', 'max:255'],
            'two_factor_code' => ['nullable', 'string'],
        ];
    }
}
