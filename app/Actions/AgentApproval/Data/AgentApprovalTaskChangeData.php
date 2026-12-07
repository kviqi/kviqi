<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One task an `update_tasks` approval changes: its title when proposed, a link to it while its
 * viewer can still see it, and each field's change.
 */
#[TypeScript]
class AgentApprovalTaskChangeData extends Data
{
    /**
     * @param  array<int, ProposedTaskFieldChangeData>  $changes
     */
    public function __construct(
        public readonly ?AgentApprovalTaskData $task,
        public readonly string $task_title,
        #[DataCollectionOf(ProposedTaskFieldChangeData::class)]
        public readonly array $changes,
    ) {}
}
