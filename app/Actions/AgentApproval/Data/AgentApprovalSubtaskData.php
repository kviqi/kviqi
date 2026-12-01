<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One subtask an approval creates, exactly as stored in its action.
 */
#[TypeScript]
class AgentApprovalSubtaskData extends Data
{
    public function __construct(
        public readonly string $title,
        public readonly ?string $description,
    ) {}
}
