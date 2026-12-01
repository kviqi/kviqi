<?php

namespace App\Actions\Changelog\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One release in the changelog: its version, when it came out, and what changed, in Markdown. */
#[TypeScript]
class ChangelogEntryData extends Data
{
    public function __construct(
        public readonly string $version,
        public readonly string $date,
        public readonly string $body,
    ) {}
}
