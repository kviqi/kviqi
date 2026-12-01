<?php

namespace App\Actions\Container\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A task on a project's overview that needs someone to look at it. */
#[TypeScript]
class ProjectAttentionTaskData extends Data
{
    /**
     * @param  'overdue'|'stuck'  $reason  past its due date, or in progress with no change for a week
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $title,
        #[LiteralTypeScriptType("'overdue' | 'stuck'")]
        public readonly string $reason,
        public readonly ?string $due_date,
        public readonly string $updated_at,
    ) {}
}
