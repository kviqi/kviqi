<?php

namespace App\Actions\AgentApproval\Data;

use App\Enums\AgentActionOutcome;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What every gateway write tool answers: `done` with what was done, or `pending` with the
 * approval it waits for and what was proposed.
 */
#[TypeScript]
class AgentActionResultData extends Data
{
    public function __construct(
        public readonly AgentActionOutcome $status,
        public readonly ?string $approval_id,
        public readonly string $result,
    ) {}
}
