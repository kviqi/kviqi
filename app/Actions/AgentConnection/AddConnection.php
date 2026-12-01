<?php

namespace App\Actions\AgentConnection;

use App\Actions\AgentConnection\Data\SaveConnectionData;
use App\Actions\AgentConnection\Helpers\EnsureConnectionUrlAllowed;
use App\Actions\AgentConnection\Helpers\GenerateConnectionPublicId;
use App\Actions\AgentConnection\Helpers\MakeConnectionSlug;
use App\Actions\AgentConnection\Helpers\ReadConnectionTools;
use App\Actions\AgentConnection\Helpers\SyncConnectionTools;
use App\Enums\ConnectionAuth;
use App\Models\AiConnection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddConnection
{
    public function __construct(
        private readonly ReadConnectionTools $readTools,
        private readonly SyncConnectionTools $syncTools,
        private readonly MakeConnectionSlug $makeSlug,
        private readonly EnsureConnectionUrlAllowed $ensureUrlAllowed,
        private readonly GenerateConnectionPublicId $generatePublicId,
    ) {}

    /**
     * Connect an outside MCP server to the admin's stack, once kviqi can read its tools with the
     * token. It reaches no agent until it is granted. Callers check `manage-connections`.
     *
     * @throws ValidationException when the address isn't allowed or the server can't be read
     */
    public function handle(User $admin, SaveConnectionData $data): AiConnection
    {
        $url = trim($data->url);

        if ($data->oauth) {
            return $this->addSigningInWithOAuth($admin, $data, $url);
        }

        $token = filled($data->token) ? trim((string) $data->token) : null;
        $tools = $this->readTools->handle($url, $token);

        return DB::transaction(function () use ($admin, $data, $url, $token, $tools): AiConnection {
            $connection = AiConnection::create([
                'public_id' => $this->generatePublicId->handle(),
                'stack_id' => $admin->stack_id,
                'created_by' => $admin->id,
                'name' => trim($data->name),
                'slug' => $this->makeSlug->handle((int) $admin->stack_id, $data->name),
                'url' => $url,
                'token' => $token,
                'tools_refreshed_at' => now(),
            ]);
            $this->syncTools->handle($connection, $tools);

            return $connection;
        });
    }

    /**
     * A connection that signs in with OAuth: saved before its tools can be read, which happens
     * once a stack admin signs in (`StartConnectionSignIn`, `FinishConnectionSignIn`).
     *
     * @throws ValidationException when the address isn't allowed
     */
    private function addSigningInWithOAuth(User $admin, SaveConnectionData $data, string $url): AiConnection
    {
        $this->ensureUrlAllowed->handle($url);

        return AiConnection::create([
            'public_id' => $this->generatePublicId->handle(),
            'stack_id' => $admin->stack_id,
            'created_by' => $admin->id,
            'name' => trim($data->name),
            'slug' => $this->makeSlug->handle((int) $admin->stack_id, $data->name),
            'url' => $url,
            'auth' => ConnectionAuth::OAuth,
            'refresh_error' => 'Sign in to read its tools.',
        ]);
    }
}
