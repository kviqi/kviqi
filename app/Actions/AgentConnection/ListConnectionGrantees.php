<?php

namespace App\Actions\AgentConnection;

use App\Actions\AgentConnection\Data\ConnectionGranteeData;
use App\Actions\AgentConnection\Data\ConnectionGranteesData;
use App\Models\AiAgent;
use App\Models\AiRuntime;
use App\Models\User;

class ListConnectionGrantees
{
    /**
     * The agents and live runtimes in the person's stack that a connection can be granted to, by name.
     * Callers check `manage-connections`.
     */
    public function handle(User $person): ConnectionGranteesData
    {
        $grantee = fn (AiAgent|AiRuntime $model): ConnectionGranteeData => new ConnectionGranteeData($model->public_id, $model->name);

        return new ConnectionGranteesData(
            agents: AiAgent::query()->withoutGlobalScope('stack')
                ->where('stack_id', $person->stack_id)
                ->orderBy('name')
                ->get(['public_id', 'name'])
                ->map($grantee)
                ->all(),
            runtimes: AiRuntime::query()->withoutGlobalScope('stack')
                ->where('stack_id', $person->stack_id)
                ->whereNull('revoked_at')
                ->orderBy('name')
                ->get(['public_id', 'name'])
                ->map($grantee)
                ->all(),
        );
    }
}
