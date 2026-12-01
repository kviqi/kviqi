<?php

namespace App\Actions\AgentRun\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What to load for a task's runs. Polls leave `with_agents` off, since the person's agents
 * rarely change while the task is open.
 */
#[TypeScript]
class GetTaskAgentPanelData extends Data
{
    public function __construct(
        public readonly bool $with_agents = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'with_agents' => ['sometimes', 'boolean'],
        ];
    }
}
