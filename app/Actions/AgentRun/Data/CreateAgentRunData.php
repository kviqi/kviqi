<?php

namespace App\Actions\AgentRun\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CreateAgentRunData extends Data
{
    public function __construct(
        public readonly string $agent_public_id,
        public readonly string $prompt,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'agent_public_id' => ['bail', 'required', 'string', 'size:10'],
            'prompt' => ['bail', 'required', 'string', 'max:20000'],
        ];
    }
}
