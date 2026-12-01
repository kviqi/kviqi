<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RuntimeSyncResultData extends Data
{
    /**
     * @param  array<int, RuntimeAttemptAckData>  $attempts
     * @param  array<int, RunManifestData>  $claims
     */
    public function __construct(
        #[DataCollectionOf(RuntimeAttemptAckData::class)]
        public readonly array $attempts,
        #[DataCollectionOf(RunManifestData::class)]
        public readonly array $claims,
        public readonly int $poll_after_seconds,
    ) {}
}
