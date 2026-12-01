<?php

namespace App\Actions\McpConnection\Data;

use App\Actions\ApiToken\Data\ApiTokenData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Connect your AI page: where the personal MCP server is, the AI apps signed in to it,
 * and the person's API tokens, which also work on it.
 */
#[TypeScript]
class McpConnectionSettingsData extends Data
{
    /**
     * @param  array<int, ConnectedAppData>  $connected_apps
     * @param  array<int, ApiTokenData>  $api_tokens
     */
    public function __construct(
        public readonly string $server_url,
        #[DataCollectionOf(ConnectedAppData::class)]
        public readonly array $connected_apps,
        #[DataCollectionOf(ApiTokenData::class)]
        public readonly array $api_tokens,
    ) {}
}
