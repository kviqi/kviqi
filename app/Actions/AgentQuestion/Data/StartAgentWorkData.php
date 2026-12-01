<?php

namespace App\Actions\AgentQuestion\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent whose plan for the task the person agrees to, so it starts the work.
 */
#[TypeScript]
class StartAgentWorkData extends Data
{
    public function __construct(
        public readonly string $agent_public_id,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'agent_public_id' => ['bail', 'required', 'string', 'size:10'],
        ];
    }
}
