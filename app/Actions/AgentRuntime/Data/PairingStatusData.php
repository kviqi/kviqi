<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The runtime token is returned once, when the pairing is approved.
 */
#[TypeScript]
class PairingStatusData extends Data
{
    public function __construct(
        public readonly bool $approved,
        public readonly ?string $runtime_token = null,
        public readonly ?string $runtime_public_id = null,
    ) {}
}
