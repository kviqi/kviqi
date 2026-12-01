<?php

namespace App\Actions\ProjectFile\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A link that downloads a project file without signing in, until `expires_at`. */
#[TypeScript]
class ProjectFileLinkData extends Data
{
    public function __construct(
        public readonly string $url,
        public readonly string $expires_at,
        public readonly int $expires_in_minutes,
    ) {}
}
