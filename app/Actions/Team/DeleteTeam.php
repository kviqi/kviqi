<?php

namespace App\Actions\Team;

use App\Actions\Realtime\BroadcastStackChange;
use App\Models\Team;

class DeleteTeam
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Delete a team. Tasks with this team are nulled via DB FK (nullOnDelete).
     */
    public function handle(Team $team): void
    {
        $stackId = (int) $team->stack_id;
        $key = $team->key;

        $team->delete();

        $this->broadcastStackChange->forStackId($stackId, 'team', $key);
    }
}
