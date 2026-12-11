<?php

namespace App\Actions\GitHub;

use App\Actions\Realtime\BroadcastStackChange;
use App\Models\StackGitHubApp;
use App\Models\User;

class DisconnectGitHubApp
{
    public function __construct(private readonly BroadcastStackChange $broadcastStackChange) {}

    /**
     * Forget the stack's GitHub App and its key. Shared agents then use their machine's own `gh`
     * login again. The app itself stays on GitHub until someone deletes it there.
     */
    public function handle(User $admin): void
    {
        StackGitHubApp::query()->where('stack_id', $admin->stack_id)->delete();

        $this->broadcastStackChange->forUser($admin, 'github_app');
    }
}
