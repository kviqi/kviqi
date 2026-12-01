<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A one-time token that pairs a machine with no code to approve. It is shown
 * once and never stored in plain text.
 */
#[TypeScript]
class InstallTokenData extends Data
{
    public function __construct(
        public readonly string $token,
        public readonly string $expires_at,
    ) {}
}
