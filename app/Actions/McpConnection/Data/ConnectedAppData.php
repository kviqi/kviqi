<?php

namespace App\Actions\McpConnection\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An AI app the person signed in to the personal MCP server with OAuth, and that can still
 * get tokens. One per app registration, such as Claude.
 */
#[TypeScript]
class ConnectedAppData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $connected_at,
        /** When it last got a token, which it does at least every hour while in use. */
        public readonly string $last_active_at,
    ) {}
}
