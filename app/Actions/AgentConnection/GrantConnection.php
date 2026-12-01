<?php

namespace App\Actions\AgentConnection;

use App\Models\AiAgent;
use App\Models\AiConnection;
use App\Models\AiConnectionGrant;
use App\Models\AiRuntime;
use App\Models\User;

class GrantConnection
{
    /**
     * Let one agent, or every agent running on a runtime, use a connection's tools from their next
     * run. Granting twice changes nothing. Callers check `manage-connections`, and find the
     * grantee in the connection's stack (`FindConnectionGrantee`).
     */
    public function handle(User $admin, AiConnection $connection, AiAgent|AiRuntime $grantee): void
    {
        AiConnectionGrant::query()->firstOrCreate(
            [
                'connection_id' => $connection->id,
                AiConnectionGrant::columnFor($grantee) => $grantee->id,
            ],
            ['granted_by' => $admin->id],
        );
    }
}
