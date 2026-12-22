<?php

namespace App\Actions\GitHubIssueTrigger;

use App\Actions\Realtime\BroadcastStackChange;
use App\Models\GitHubIssueTrigger;

class DeleteGitHubIssueTrigger
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Remove a GitHub issue label trigger and its delivery log.
     */
    public function handle(GitHubIssueTrigger $trigger): void
    {
        $stackId = (int) $trigger->stack_id;
        $publicId = $trigger->public_id;

        $trigger->delete();

        $this->broadcastStackChange->forStackId($stackId, 'github_issue_trigger', $publicId);
    }
}
