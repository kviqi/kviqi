<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The container a `create_tasks` approval adds tasks to, as it is now, for linking to it.
 */
#[TypeScript]
class AgentApprovalContainerData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
    ) {}
}
