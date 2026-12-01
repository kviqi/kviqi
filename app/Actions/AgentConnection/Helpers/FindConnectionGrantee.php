<?php

namespace App\Actions\AgentConnection\Helpers;

use App\Actions\AgentConnection\Data\ConnectionGrantData;
use App\Models\AiAgent;
use App\Models\AiConnection;
use App\Models\AiRuntime;
use Illuminate\Validation\ValidationException;

class FindConnectionGrantee
{
    /**
     * The agent or runtime in the connection's stack that a grant names.
     *
     * @throws ValidationException when it names none there
     */
    public function handle(AiConnection $connection, ConnectionGrantData $data): AiAgent|AiRuntime
    {
        if ($data->agent !== null) {
            return AiAgent::query()->withoutGlobalScope('stack')
                ->where('stack_id', $connection->stack_id)
                ->where('public_id', $data->agent)
                ->first()
                ?? throw ValidationException::withMessages(['agent' => ['No agent with that id here.']]);
        }

        return AiRuntime::query()->withoutGlobalScope('stack')
            ->where('stack_id', $connection->stack_id)
            ->whereNull('revoked_at')
            ->where('public_id', (string) $data->runtime)
            ->first()
            ?? throw ValidationException::withMessages(['runtime' => ['No runtime with that id here.']]);
    }
}
