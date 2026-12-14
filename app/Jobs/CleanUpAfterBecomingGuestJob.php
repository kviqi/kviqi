<?php

namespace App\Jobs;

use App\Actions\Stack\Helpers\LeaveConversationsOutsideProjects;
use App\Actions\Stack\Helpers\StopAgentWorkForGuest;
use App\Enums\StackRole;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;

/**
 * Tidy up after someone became a guest: they leave the chats and channels outside their
 * projects, and the agent work they set going stops. Each step only touches what is still
 * left to do, so a retry after a failure picks up where it stopped. Starting any agent work
 * checks the role again, so nothing starts before this has run.
 */
#[Tries(3)]
#[Backoff([30, 120])]
class CleanUpAfterBecomingGuestJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $userId)
    {
        $this->onQueue('ai');
    }

    public function handle(
        LeaveConversationsOutsideProjects $leaveConversationsOutsideProjects,
        StopAgentWorkForGuest $stopAgentWorkForGuest,
    ): void {
        $user = User::query()->find($this->userId);

        // Made a member again before this ran, or gone: nothing to tidy.
        if ($user === null || $user->stack_role !== StackRole::Guest) {
            return;
        }

        $leaveConversationsOutsideProjects->handle($user);
        $stopAgentWorkForGuest->handle($user);
    }
}
