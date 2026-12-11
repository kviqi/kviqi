<?php

namespace App\Actions\NotificationSettings\Data;

use App\Enums\EmailNotificationMode;
use App\Models\UserNotificationSetting;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A person's email notification preferences. Everything defaults to off.
 */
#[TypeScript]
class NotificationSettingsData extends Data
{
    public function __construct(
        public readonly bool $email_assigned,
        public readonly bool $email_mentioned,
        public readonly bool $email_replied,
        public readonly bool $email_agent_waiting,
        public readonly EmailNotificationMode $email_mode,
        public readonly int $digest_hour,
        public readonly string $digest_timezone,
        public readonly bool $email_available,
    ) {}

    public static function fromModel(?UserNotificationSetting $setting, bool $emailAvailable): self
    {
        if ($setting === null) {
            return new self(
                email_assigned: false,
                email_mentioned: false,
                email_replied: false,
                email_agent_waiting: false,
                email_mode: EmailNotificationMode::Batched,
                digest_hour: UserNotificationSetting::DEFAULT_DIGEST_HOUR,
                digest_timezone: UserNotificationSetting::DEFAULT_DIGEST_TIMEZONE,
                email_available: $emailAvailable,
            );
        }

        return new self(
            email_assigned: $setting->email_assigned,
            email_mentioned: $setting->email_mentioned,
            email_replied: $setting->email_replied,
            email_agent_waiting: $setting->email_agent_waiting,
            email_mode: $setting->email_mode,
            digest_hour: $setting->digest_hour,
            digest_timezone: $setting->digest_timezone,
            email_available: $emailAvailable,
        );
    }
}
