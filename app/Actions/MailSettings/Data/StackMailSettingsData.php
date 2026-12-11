<?php

namespace App\Actions\MailSettings\Data;

use App\Enums\MailProvider;
use App\Models\StackMailSetting;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What Stack Settings → Mail shows. The SMTP password or Resend API key is never included.
 */
#[TypeScript]
class StackMailSettingsData extends Data
{
    public function __construct(
        public readonly bool $configured,
        public readonly bool $is_usable,
        public readonly ?MailProvider $provider,
        public readonly ?string $from_address,
        public readonly ?string $from_name,
        public readonly ?string $host,
        public readonly ?int $port,
        public readonly ?string $scheme,
        public readonly ?string $username,
        public readonly bool $has_secret,
        public readonly bool $secret_unreadable,
        public readonly ?string $verified_at,
        public readonly bool $shared_mailer_available,
        public readonly ?int $shared_daily_limit,
        public readonly int $shared_sent_today,
    ) {}

    public static function fromModel(
        ?StackMailSetting $setting,
        bool $sharedMailerAvailable,
        ?int $sharedDailyLimit,
        int $sharedSentToday,
    ): self {
        if ($setting === null) {
            return new self(
                configured: false,
                is_usable: false,
                provider: null,
                from_address: null,
                from_name: null,
                host: null,
                port: null,
                scheme: null,
                username: null,
                has_secret: false,
                secret_unreadable: false,
                verified_at: null,
                shared_mailer_available: $sharedMailerAvailable,
                shared_daily_limit: $sharedDailyLimit,
                shared_sent_today: $sharedSentToday,
            );
        }

        return new self(
            configured: true,
            is_usable: $setting->isUsable(),
            provider: $setting->provider,
            from_address: $setting->from_address,
            from_name: $setting->from_name,
            host: $setting->host,
            port: $setting->port,
            scheme: $setting->scheme,
            username: $setting->username,
            has_secret: $setting->hasSecret(),
            secret_unreadable: $setting->isSecretUnreadable(),
            verified_at: $setting->verified_at?->toIso8601String(),
            shared_mailer_available: $sharedMailerAvailable,
            shared_daily_limit: $sharedDailyLimit,
            shared_sent_today: $sharedSentToday,
        );
    }
}
