<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One setting a proposed routine update changes, in words. `becomes_do_it` marks a May do
 * action turned to Do it, which the card warns about.
 */
#[TypeScript]
class ProposedRoutineFieldChangeData extends Data
{
    public function __construct(
        public readonly string $field,
        public readonly string $from,
        public readonly string $to,
        public readonly bool $becomes_do_it = false,
    ) {}
}
