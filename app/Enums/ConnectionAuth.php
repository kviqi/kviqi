<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** How kviqi signs in to a connection's MCP server. */
#[TypeScript]
enum ConnectionAuth: string
{
    /** A bearer token a stack admin pasted, or none. */
    case Token = 'token';

    /** OAuth: a stack admin signs in once, and kviqi keeps the tokens and renews them. */
    case OAuth = 'oauth';
}
