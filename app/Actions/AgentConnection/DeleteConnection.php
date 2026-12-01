<?php

namespace App\Actions\AgentConnection;

use App\Models\AiConnection;

class DeleteConnection
{
    /**
     * Remove a connection, with its token, tools and grants. Runs already going lose its tools on
     * their next call. Callers check `manage-connections`.
     */
    public function handle(AiConnection $connection): void
    {
        $connection->delete();
    }
}
