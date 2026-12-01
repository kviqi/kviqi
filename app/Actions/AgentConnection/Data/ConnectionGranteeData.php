<?php

namespace App\Actions\AgentConnection\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** An agent or runtime a connection can be granted to. */
#[TypeScript]
class ConnectionGranteeData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
    ) {}
}
