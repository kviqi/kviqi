<?php

namespace App\Actions\GitHubCiTrigger;

use App\Actions\Realtime\BroadcastStackChange;
use App\Models\GitHubCiTrigger;

class DeleteGitHubCiTrigger
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Remove a GitHub CI failure trigger and its delivery log.
     */
    public function handle(GitHubCiTrigger $trigger): void
    {
        $stackId = (int) $trigger->stack_id;
        $publicId = $trigger->public_id;

        $trigger->delete();

        $this->broadcastStackChange->forStackId($stackId, 'github_ci_trigger', $publicId);
    }
}
