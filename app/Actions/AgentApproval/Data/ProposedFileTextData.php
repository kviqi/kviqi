<?php

namespace App\Actions\AgentApproval\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The whole text of a file an agent proposes to save, exactly as it would be stored. */
#[TypeScript]
class ProposedFileTextData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string $content,
    ) {}
}
