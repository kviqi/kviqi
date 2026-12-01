<?php

namespace App\Actions\AgentConnection;

use App\Actions\AgentConnection\Data\SaveConnectionData;
use App\Actions\AgentConnection\Helpers\ConnectionCredentials;
use App\Actions\AgentConnection\Helpers\EnsureConnectionUrlAllowed;
use App\Actions\AgentConnection\Helpers\ReadConnectionTools;
use App\Actions\AgentConnection\Helpers\SyncConnectionTools;
use App\Enums\ConnectionAuth;
use App\Models\AiConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateConnection
{
    public function __construct(
        private readonly ReadConnectionTools $readTools,
        private readonly SyncConnectionTools $syncTools,
        private readonly ConnectionCredentials $credentials,
        private readonly EnsureConnectionUrlAllowed $ensureUrlAllowed,
    ) {}

    /**
     * Rename a connection or change its address or token. Its tools are read again with the new
     * details, keeping the modes of tools it still offers. Its slug, and so its tools' names on the
     * gateway, stay. Callers check `manage-connections`.
     *
     * @throws ValidationException when the address isn't allowed or the server can't be read
     */
    public function handle(AiConnection $connection, SaveConnectionData $data): AiConnection
    {
        $url = trim($data->url);

        if ($connection->auth === ConnectionAuth::OAuth) {
            return $this->updateSigningInWithOAuth($connection, $data, $url);
        }

        $token = match (true) {
            filled($data->token) => trim((string) $data->token),
            $data->clear_token => null,
            default => $connection->token,
        };
        $tools = $this->readTools->handle($url, $token);

        return DB::transaction(function () use ($connection, $data, $url, $token, $tools): AiConnection {
            $connection->update([
                'name' => trim($data->name),
                'url' => $url,
                'token' => $token,
                'tools_refreshed_at' => now(),
                'refresh_error' => null,
            ]);
            $this->syncTools->handle($connection, $tools);

            return $connection;
        });
    }

    /**
     * An OAuth connection keeps its sign-in at the same address and reads its tools with it. At a
     * new address its sign-in is dropped, and a stack admin signs in again.
     *
     * @throws ValidationException when the address isn't allowed or the server can't be read
     */
    private function updateSigningInWithOAuth(AiConnection $connection, SaveConnectionData $data, string $url): AiConnection
    {
        if ($url !== $connection->url) {
            $this->ensureUrlAllowed->handle($url);
            $connection->update(['name' => trim($data->name), 'url' => $url, 'oauth' => null, 'refresh_error' => 'Sign in to read its tools.']);

            return $connection;
        }

        $tools = $this->readTools->handle($url, $this->credentials->token($connection));

        return DB::transaction(function () use ($connection, $data, $tools): AiConnection {
            $connection->update(['name' => trim($data->name), 'tools_refreshed_at' => now(), 'refresh_error' => null]);
            $this->syncTools->handle($connection, $tools);

            return $connection;
        });
    }
}
