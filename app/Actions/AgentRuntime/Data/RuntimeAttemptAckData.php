<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A fenced attempt is no longer live, so the daemon must stop working on it.
 */
#[TypeScript]
class RuntimeAttemptAckData extends Data
{
    public function __construct(
        public readonly string $attempt,
        public readonly int $acknowledged_seq,
        public readonly bool $fenced,
    ) {}
}
