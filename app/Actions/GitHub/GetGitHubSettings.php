<?php

namespace App\Actions\GitHub;

use App\Actions\GitHub\Data\GitHubSettingsData;
use App\Models\StackGitHubSetting;
use App\Models\User;

class GetGitHubSettings
{
    /**
     * Return whether the stack has a GitHub token, and whose it is.
     */
    public function handle(User $user): GitHubSettingsData
    {
        return GitHubSettingsData::fromModel(
            StackGitHubSetting::query()->where('stack_id', $user->stack_id)->first(),
        );
    }
}
