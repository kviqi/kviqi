<?php

namespace App\Actions\AgentConnection;

use App\Actions\AgentConnection\Data\ConnectionData;
use App\Models\AiConnection;
use App\Models\User;

class ListConnections
{
    /**
     * The outside MCP servers connected to the person's stack, by name. Callers check `manage-connections`.
     *
     * @return array<int, ConnectionData>
     */
    public function handle(User $person): array
    {
        return AiConnection::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $person->stack_id)
            ->with(ShowConnection::relations())
            ->orderBy('name')
            ->get()
            ->map(fn (AiConnection $connection): ConnectionData => ConnectionData::fromModel($connection))
            ->all();
    }
}
