<?php

namespace App\Actions\AgentFollowUp\Data;

use App\Enums\AgentFollowUpStatus;
use App\Models\AiFollowUp;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AgentFollowUpData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $due_at,
        public readonly string $note,
        public readonly AgentFollowUpStatus $status,
        public readonly ?string $task_public_id,
    ) {}

    public static function fromModel(AiFollowUp $followUp): self
    {
        return new self(
            public_id: $followUp->public_id,
            due_at: $followUp->due_at->toIso8601String(),
            note: $followUp->note,
            status: $followUp->status,
            task_public_id: $followUp->task?->public_id,
        );
    }
}
