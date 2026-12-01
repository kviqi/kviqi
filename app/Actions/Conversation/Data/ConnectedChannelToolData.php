<?php

namespace App\Actions\Conversation\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tool just connected to a channel, with its secret. This is the only time the key is shown:
 * only its hash is kept.
 */
#[TypeScript]
class ConnectedChannelToolData extends Data
{
    /**
     * @param  string  $key  the secret key, sent as `Authorization: Bearer <key>`
     * @param  string  $hook_url  the URL to post to with the key as a bearer token
     * @param  string  $webhook_url  a URL with the key in it, for tools that only take a URL
     */
    public function __construct(
        public readonly ChannelToolData $tool,
        public readonly string $key,
        public readonly string $hook_url,
        public readonly string $webhook_url,
    ) {}
}
