<?php

namespace App\Actions\NotificationSettings;

use App\Actions\NotificationSettings\Data\NotificationSettingsData;
use App\Actions\NotificationSettings\Data\UpdateNotificationSettingsData;
use App\Actions\NotificationSettings\Helpers\QueueEmailNotification;
use App\Actions\Routine\Helpers\RoutineMail;
use App\Enums\EmailNotificationMode;
use App\Jobs\SendEmailNotificationBatch;
use App\Models\EmailNotificationItem;
use App\Models\User;
use App\Models\UserNotificationSetting;

class UpdateNotificationSettings
{
    public function __construct(
        private readonly RoutineMail $routineMail,
    ) {}

    /**
     * Save or partially update the person's email notification preferences. Omitted fields keep
     * their current value (or default off / batched / 08:00 UTC). Switching from daily digest to
     * batched gives any pending digest items a batch due time and schedules a batch send.
     */
    public function handle(User $user, UpdateNotificationSettingsData $data): NotificationSettingsData
    {
        $existing = UserNotificationSetting::query()->where('user_id', $user->id)->first();

        $setting = UserNotificationSetting::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'email_assigned' => $data->email_assigned ?? ($existing !== null ? $existing->email_assigned : false),
                'email_mentioned' => $data->email_mentioned ?? ($existing !== null ? $existing->email_mentioned : false),
                'email_replied' => $data->email_replied ?? ($existing !== null ? $existing->email_replied : false),
                'email_agent_waiting' => $data->email_agent_waiting ?? ($existing !== null ? $existing->email_agent_waiting : false),
                'email_mode' => $data->email_mode ?? ($existing !== null ? $existing->email_mode : EmailNotificationMode::Batched),
                'digest_hour' => $data->digest_hour ?? ($existing !== null ? $existing->digest_hour : UserNotificationSetting::DEFAULT_DIGEST_HOUR),
                'digest_timezone' => $data->digest_timezone ?? ($existing !== null ? $existing->digest_timezone : UserNotificationSetting::DEFAULT_DIGEST_TIMEZONE),
            ],
        );

        if (! $setting->hasAnyEnabled()) {
            EmailNotificationItem::query()
                ->where('user_id', $user->id)
                ->pending()
                ->update(['skipped_at' => now()]);
        } elseif ($setting->email_mode === EmailNotificationMode::Batched) {
            $sendAfter = now()->addMinutes(QueueEmailNotification::BATCH_DELAY_MINUTES);

            $updated = EmailNotificationItem::query()
                ->where('user_id', $user->id)
                ->pending()
                ->whereNull('send_after')
                ->update(['send_after' => $sendAfter]);

            if ($updated > 0) {
                SendEmailNotificationBatch::dispatch($user->id)
                    ->delay($sendAfter)
                    ->afterCommit();
            }
        }

        return NotificationSettingsData::fromModel($setting, $this->routineMail->isServerMailerAvailable());
    }
}
