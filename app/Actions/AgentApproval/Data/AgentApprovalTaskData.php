<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The task an approval acts on, as it is now, for linking to it.
 */
#[TypeScript]
class AgentApprovalTaskData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $title,
    ) {}
}
