<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RuntimeEventData extends Data
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly int $seq,
        public readonly string $type,
        public readonly array $payload = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'seq' => ['bail', 'required', 'integer', 'min:1'],
            'type' => ['bail', 'required', 'string', 'max:64'],
            'payload' => ['sometimes', 'array'],
        ];
    }
}
