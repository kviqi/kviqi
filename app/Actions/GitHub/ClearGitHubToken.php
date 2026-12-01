<?php

namespace App\Actions\GitHub;

use App\Actions\GitHub\Data\GitHubSettingsData;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\StackGitHubSetting;
use App\Models\User;

class ClearGitHubToken
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Remove the stack's GitHub token. Pull requests then show "status unavailable".
     */
    public function handle(User $actor): GitHubSettingsData
    {
        StackGitHubSetting::query()->where('stack_id', $actor->stack_id)->delete();

        $this->broadcastStackChange->forUser($actor, 'github_settings');

        return GitHubSettingsData::fromModel(null);
    }
}
