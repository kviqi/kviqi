<?php

namespace App\Actions\NotificationSettings;

use App\Models\EmailNotificationItem;
use App\Models\User;
use App\Models\UserNotificationSetting;

class UnsubscribeEmailNotifications
{
    /**
     * Turn off every email notification category for this person and skip any queued items.
     */
    public function handle(User $user): void
    {
        UserNotificationSetting::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'email_assigned' => false,
                'email_mentioned' => false,
                'email_replied' => false,
                'email_agent_waiting' => false,
            ],
        );

        EmailNotificationItem::query()
            ->where('user_id', $user->id)
            ->pending()
            ->update(['skipped_at' => now()]);
    }
}
