<?php

namespace App\Actions\AgentConnection;

use App\Models\AiAgent;
use App\Models\AiConnection;
use App\Models\AiConnectionGrant;
use App\Models\AiRuntime;

class RevokeConnection
{
    /**
     * Take a connection away from an agent or a runtime. Runs already going lose its tools on their
     * next call, unless a grant on their agent or runtime still gives it. Callers check
     * `revoke-connection`.
     */
    public function handle(AiConnection $connection, AiAgent|AiRuntime $grantee): void
    {
        $connection->grants()
            ->where(AiConnectionGrant::columnFor($grantee), $grantee->id)
            ->delete();
    }
}
