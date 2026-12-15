<?php

namespace App\Actions\Docs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One public guide in the docs sidebar and index. */
#[TypeScript]
class DocPageSummaryData extends Data
{
    public function __construct(
        public readonly string $slug,
        public readonly string $title,
        public readonly string $summary,
    ) {}
}
