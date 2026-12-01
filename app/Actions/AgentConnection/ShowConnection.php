<?php

namespace App\Actions\AgentConnection;

use App\Actions\AgentConnection\Data\ConnectionData;
use App\Models\AiConnection;
use Closure;

class ShowConnection
{
    /**
     * What `ConnectionData` reads: its tools, and the agents and live runtimes it is granted to.
     *
     * @return array<int|string, string|Closure>
     */
    public static function relations(): array
    {
        return ['tools', 'grants.agent', 'grants.runtime' => fn ($runtime) => $runtime->whereNull('revoked_at')];
    }

    /**
     * A connection with its tools and the agents and live runtimes it is granted to. Callers check `manage-connections`.
     */
    public function handle(AiConnection $connection): ConnectionData
    {
        return ConnectionData::fromModel($connection->load(self::relations()));
    }
}
