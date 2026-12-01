<?php

namespace App\Actions\AgentRuntime\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where and how a run calls kviqi tools. The daemon joins `path` to the server
 * URL it is configured with, and sends `token` as a bearer token.
 */
#[TypeScript]
class RunGatewayData extends Data
{
    /**
     * @param  list<string>  $tools
     */
    public function __construct(
        public readonly string $path,
        public readonly string $token,
        public readonly array $tools,
    ) {}
}
