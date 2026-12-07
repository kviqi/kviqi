<?php

namespace App\Actions\AgentApproval\Data;

use App\Enums\TaskChangeField;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One field an `update_tasks` approval changes on a task, in words: what it was when proposed
 * and what it becomes. Null is no value, such as no due date or nobody assigned.
 */
#[TypeScript]
class ProposedTaskFieldChangeData extends Data
{
    public function __construct(
        public readonly TaskChangeField $field,
        public readonly ?string $from,
        public readonly ?string $to,
    ) {}
}
