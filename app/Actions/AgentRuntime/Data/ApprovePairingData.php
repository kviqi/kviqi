<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ApprovePairingData extends Data
{
    public function __construct(
        public readonly string $user_code,
        /** What to call the runtime; empty keeps the name the machine sent. */
        public readonly ?string $name = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'user_code' => ['bail', 'required', 'string', 'max:16'],
            'name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
