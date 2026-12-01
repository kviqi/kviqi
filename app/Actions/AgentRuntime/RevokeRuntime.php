<?php

namespace App\Actions\AgentRuntime;

use App\Models\AiRuntime;

class RevokeRuntime
{
    /**
     * Stop a runtime from syncing. Its unfinished runs can be cancelled by a person.
     */
    public function handle(AiRuntime $runtime): void
    {
        $runtime->update(['revoked_at' => now()]);
    }
}
