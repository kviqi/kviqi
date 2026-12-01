<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who a new install token's machine is for: the person making it, or, from a
 * stack admin, the whole stack.
 */
#[TypeScript]
class CreateInstallTokenData extends Data
{
    public function __construct(
        public readonly bool $shared = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'shared' => ['sometimes', 'boolean'],
        ];
    }
}
