<?php

namespace App\Actions\GitHub;

use App\Actions\GitHub\Data\GitHubAppData;
use App\Actions\GitHub\Helpers\GitHubAppClient;
use App\Models\StackGitHubApp;
use App\Models\User;

class GetGitHubApp
{
    public function __construct(private readonly GitHubAppClient $gitHubAppClient) {}

    /**
     * The stack's kviqi GitHub App and the accounts it's installed on, or null when it has none.
     */
    public function handle(User $user): ?GitHubAppData
    {
        $app = StackGitHubApp::query()->where('stack_id', $user->stack_id)->first();

        return $app === null ? null : GitHubAppData::fromModel($app, $this->gitHubAppClient->installations($app));
    }
}
