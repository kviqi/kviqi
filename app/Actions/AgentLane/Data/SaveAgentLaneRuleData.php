<?php

namespace App\Actions\AgentLane\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's lane rule in a project. Every lane is optional: a status key in the project's set, or
 * null for none. Only a code review agent has a changes lane.
 */
#[TypeScript]
class SaveAgentLaneRuleData extends Data
{
    public function __construct(
        public readonly ?string $listen_status_key = null,
        public readonly bool $only_when_assigned = false,
        public readonly ?string $start_status_key = null,
        public readonly ?string $done_status_key = null,
        public readonly ?string $changes_status_key = null,
        public readonly ?string $waiting_status_key = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'listen_status_key' => ['nullable', 'string', 'max:64'],
            'only_when_assigned' => ['boolean'],
            'start_status_key' => ['nullable', 'string', 'max:64'],
            'done_status_key' => ['nullable', 'string', 'max:64'],
            'changes_status_key' => ['nullable', 'string', 'max:64'],
            'waiting_status_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
