<?php

namespace App\Actions\Docs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One public documentation guide rendered from `docs/features/*.md`. */
#[TypeScript]
class DocPageData extends Data
{
    public function __construct(
        public readonly string $slug,
        public readonly string $title,
        public readonly string $description,
        public readonly string $summary,
        public readonly string $body,
    ) {}
}
