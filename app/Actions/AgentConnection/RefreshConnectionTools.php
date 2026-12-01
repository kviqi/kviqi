<?php

namespace App\Actions\AgentConnection;

use App\Actions\AgentConnection\Helpers\ConnectionCredentials;
use App\Actions\AgentConnection\Helpers\McpConnectionClient;
use App\Actions\AgentConnection\Helpers\ReadConnectionTools;
use App\Actions\AgentConnection\Helpers\SyncConnectionTools;
use App\Models\AiConnection;
use Throwable;

class RefreshConnectionTools
{
    public function __construct(
        private readonly McpConnectionClient $client,
        private readonly SyncConnectionTools $syncTools,
        private readonly ConnectionCredentials $credentials,
    ) {}

    /**
     * Read a connection's tools again, for when its server adds or changes some. When it can't be
     * read, its tools stay as they were and `refresh_error` says why. Callers check `manage-connections`.
     */
    public function handle(AiConnection $connection): AiConnection
    {
        try {
            $tools = $this->client->listTools($connection->url, $this->credentials->token($connection));
        } catch (Throwable $exception) {
            $connection->update(['refresh_error' => ReadConnectionTools::reason($exception)]);

            return $connection;
        }

        $this->syncTools->handle($connection, $tools);
        $connection->update(['tools_refreshed_at' => now(), 'refresh_error' => null]);

        return $connection;
    }
}
