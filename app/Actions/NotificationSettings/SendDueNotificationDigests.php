<?php

namespace App\Actions\NotificationSettings;

use App\Actions\NotificationSettings\Helpers\SendPendingEmailNotifications;
use App\Enums\EmailNotificationMode;
use App\Models\EmailNotificationItem;
use App\Models\User;
use App\Models\UserNotificationSetting;
use Carbon\CarbonImmutable;
use Throwable;

class SendDueNotificationDigests
{
    public function __construct(
        private readonly SendPendingEmailNotifications $sender,
    ) {}

    /**
     * Send due daily digest emails and sweep any overdue batched items whose delayed job did not
     * run. Returns how many emails were sent.
     */
    public function handle(): int
    {
        $sentEmails = 0;

        $pendingDigestUserIds = EmailNotificationItem::query()
            ->pending()
            ->distinct()
            ->pluck('user_id');

        if ($pendingDigestUserIds->isEmpty()) {
            return 0;
        }

        $digestSettings = UserNotificationSetting::query()
            ->with('user')
            ->whereIn('user_id', $pendingDigestUserIds)
            ->where('email_mode', EmailNotificationMode::DailyDigest)
            ->get();

        foreach ($digestSettings as $setting) {
            if (! $setting->hasAnyEnabled() || $setting->user === null || ! $this->isDigestDue($setting)) {
                continue;
            }

            if ($this->sender->handle($setting->user, isDigest: true) > 0) {
                $sentEmails++;
            }
        }

        $overdueBatchedUserIds = EmailNotificationItem::query()
            ->pending()
            ->whereNotNull('send_after')
            ->where('send_after', '<=', now()->subMinutes(2))
            ->distinct()
            ->pluck('user_id');

        if ($overdueBatchedUserIds->isNotEmpty()) {
            $users = User::query()->whereIn('id', $overdueBatchedUserIds)->get();

            foreach ($users as $user) {
                if ($this->sender->handle($user, isDigest: false) > 0) {
                    $sentEmails++;
                }
            }
        }

        return $sentEmails;
    }

    /**
     * Whether it is at or past the person's configured digest hour today in their timezone, and
     * they haven't already received a digest today.
     */
    public function isDigestDue(UserNotificationSetting $setting): bool
    {
        try {
            $timezone = $setting->digest_timezone ?: UserNotificationSetting::DEFAULT_DIGEST_TIMEZONE;
            $localNow = CarbonImmutable::now($timezone);
        } catch (Throwable) {
            $timezone = UserNotificationSetting::DEFAULT_DIGEST_TIMEZONE;
            $localNow = CarbonImmutable::now($timezone);
        }

        if ($localNow->hour < $setting->digest_hour) {
            return false;
        }

        if ($setting->last_digest_sent_at === null) {
            return true;
        }

        return $setting->last_digest_sent_at->copy()->setTimezone($timezone)->toDateString() < $localNow->toDateString();
    }
}
