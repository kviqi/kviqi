<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RuntimeToolData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $version,
        /** Where the tool gets its model, such as `vertex` for Google Cloud Vertex AI or `deepseek` for Claude Code on DeepSeek's API, or null for its own login or key. A newer runtime may report one this server doesn't know. */
        public readonly ?string $provider = null,
    ) {}
}
