<?php

namespace App\Jobs;

use App\Actions\NotificationSettings\Helpers\SendPendingEmailNotifications;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;

/**
 * Sends one person's batched unseen email notifications after the short delay window.
 */
#[Tries(3)]
#[Backoff([30, 120])]
class SendEmailNotificationBatch implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $userId,
    ) {
        $this->onQueue('ai');
    }

    public function handle(SendPendingEmailNotifications $sender): void
    {
        $user = User::query()->find($this->userId);

        if ($user === null) {
            return;
        }

        $sender->handle($user, isDigest: false);
    }
}
