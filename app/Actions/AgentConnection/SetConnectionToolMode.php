<?php

namespace App\Actions\AgentConnection;

use App\Actions\AgentConnection\Data\SetConnectionToolModeData;
use App\Models\AiConnection;
use App\Models\AiConnectionTool;
use Illuminate\Validation\ValidationException;

class SetConnectionToolMode
{
    /**
     * Set what agents may do with one of a connection's tools (off, ask first or do it), for every run it is granted to. A run already
     * going can't call a tool turned off. Callers check `manage-connections`.
     *
     * @throws ValidationException when the connection has no such tool
     */
    public function handle(AiConnection $connection, SetConnectionToolModeData $data): AiConnectionTool
    {
        $tool = $connection->tools()->where('name', $data->tool)->first()
            ?? throw ValidationException::withMessages(['tool' => ['This connection has no tool of that name.']]);

        $tool->update(['mode' => $data->mode]);

        return $tool;
    }
}
