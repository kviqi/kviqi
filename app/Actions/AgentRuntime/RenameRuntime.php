<?php

namespace App\Actions\AgentRuntime;

use App\Actions\AgentRuntime\Data\RenameRuntimeData;
use App\Models\AiRuntime;

class RenameRuntime
{
    /**
     * Give a runtime the name people see when they pick where an agent runs.
     */
    public function handle(AiRuntime $runtime, RenameRuntimeData $data): AiRuntime
    {
        $runtime->update(['name' => trim($data->name)]);

        return $runtime;
    }
}
