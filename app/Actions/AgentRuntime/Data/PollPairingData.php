<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class PollPairingData extends Data
{
    public function __construct(
        public readonly string $device_code,
        /** The machine's name, sent when it pairs with an install token. */
        public readonly ?string $name = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'device_code' => ['bail', 'required', 'string', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
