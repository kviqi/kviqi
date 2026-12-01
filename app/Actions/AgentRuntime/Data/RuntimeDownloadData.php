<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One published build of the `kviqi` program, for one system. */
#[TypeScript]
class RuntimeDownloadData extends Data
{
    /**
     * @param  'macos'|'linux'|'windows'  $platform
     */
    public function __construct(
        public readonly string $platform,
        public readonly string $label,
        public readonly string $url,
    ) {}
}
