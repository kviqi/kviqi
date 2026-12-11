<?php

namespace App\Console\Commands;

use App\Actions\NotificationSettings\SendDueNotificationDigests;
use Illuminate\Console\Command;

class SendNotificationDigests extends Command
{
    /**
     * @var string
     */
    protected $signature = 'kviqi:send-notification-digests';

    /**
     * @var string
     */
    protected $description = 'Send due daily notification digest emails and sweep any overdue batched notifications.';

    public function handle(SendDueNotificationDigests $action): int
    {
        $sent = $action->handle();
        $this->info("Sent {$sent} notification email(s).");

        return self::SUCCESS;
    }
}
