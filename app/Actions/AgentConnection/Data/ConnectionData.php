<?php

namespace App\Actions\AgentConnection\Data;

use App\Enums\ConnectionAuth;
use App\Models\AiConnection;
use App\Models\AiConnectionGrant;
use App\Models\AiConnectionTool;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An outside MCP server connected to the stack, its tools, and the agents and runtimes it is
 * granted to. The token is never shown; `has_token` says whether one is saved.
 */
#[TypeScript]
class ConnectionData extends Data
{
    /**
     * @param  array<int, ConnectionToolData>  $tools
     * @param  array<int, ConnectionGranteeData>  $agents  granted one by one
     * @param  array<int, ConnectionGranteeData>  $runtimes  granted to every agent running there
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly string $slug,
        public readonly string $url,
        public readonly bool $has_token,
        /** How kviqi signs in to it: a token, or OAuth. */
        public readonly ConnectionAuth $auth,
        /** For OAuth, whether a stack admin has signed in. */
        public readonly bool $is_signed_in,
        public readonly ?string $tools_refreshed_at,
        public readonly ?string $refresh_error,
        #[DataCollectionOf(ConnectionToolData::class)]
        public readonly array $tools,
        #[DataCollectionOf(ConnectionGranteeData::class)]
        public readonly array $agents,
        #[DataCollectionOf(ConnectionGranteeData::class)]
        public readonly array $runtimes,
    ) {}

    /**
     * From a connection loaded with `tools` and `grants.agent` and `grants.runtime`.
     */
    public static function fromModel(AiConnection $connection): self
    {
        $grantees = fn (string $relation) => $connection->grants
            ->map(fn (AiConnectionGrant $grant) => $grant->{$relation})
            ->filter()
            ->sortBy('name')
            ->map(fn ($grantee): ConnectionGranteeData => new ConnectionGranteeData($grantee->public_id, $grantee->name))
            ->values()
            ->all();

        return new self(
            public_id: $connection->public_id,
            name: $connection->name,
            slug: $connection->slug,
            url: $connection->url,
            has_token: filled($connection->token),
            auth: $connection->auth,
            is_signed_in: $connection->oauth !== null,
            tools_refreshed_at: $connection->tools_refreshed_at?->toIso8601String(),
            refresh_error: $connection->refresh_error,
            tools: $connection->tools->sortBy('name')->map(fn (AiConnectionTool $tool): ConnectionToolData => ConnectionToolData::fromModel($tool))->values()->all(),
            agents: $grantees('agent'),
            runtimes: $grantees('runtime'),
        );
    }
}
