<?php

namespace App\Actions\MailSettings\Helpers;

use App\Enums\MailProvider;
use App\Models\StackMailSetting;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Testing\Fakes\MailFake;
use RuntimeException;

/**
 * Builds an isolated per-stack mailer from a `StackMailSetting` and sends a mailable through it,
 * without touching the application's shared mail configuration.
 */
class BuildStackMailer
{
    public const int SMTP_TIMEOUT_SECONDS = 15;

    public function __construct(
        private readonly EnsureSmtpHostAllowed $ensureSmtpHostAllowed,
    ) {}

    /**
     * Send `$mailable` to `$to` using the stack's own SMTP server or Resend account.
     *
     * @param  string|list<string>  $to
     */
    public function send(StackMailSetting $setting, string|array $to, Mailable $mailable): void
    {
        if (! $setting->isUsable()) {
            throw new RuntimeException('This workspace\'s mail settings are incomplete or unreadable.');
        }

        if ($setting->provider === MailProvider::Smtp && $setting->host !== null) {
            $this->ensureSmtpHostAllowed->handle($setting->host);
        }

        $fromName = filled($setting->from_name) ? (string) $setting->from_name : (string) config('mail.from.name');

        if (Mail::getFacadeRoot() instanceof MailFake) {
            $mailable->from($setting->from_address, $fromName);
            Mail::to($to)->send($mailable);

            return;
        }

        $mailer = $this->build($setting, $fromName);
        $mailer->to($to)->send($mailable);
    }

    /**
     * Build a standalone Laravel `Mailer` for this stack's settings.
     */
    public function build(StackMailSetting $setting, ?string $fromName = null): Mailer
    {
        $mailer = Mail::build($this->mailerConfig($setting));
        $mailer->alwaysFrom(
            $setting->from_address,
            $fromName ?? (filled($setting->from_name) ? (string) $setting->from_name : (string) config('mail.from.name')),
        );

        return $mailer;
    }

    /**
     * The `Mail::build()` configuration array for this stack's provider.
     *
     * @return array<string, mixed>
     */
    public function mailerConfig(StackMailSetting $setting): array
    {
        return match ($setting->provider) {
            MailProvider::Smtp => [
                'transport' => 'smtp',
                'scheme' => $setting->scheme,
                'host' => $setting->host,
                'port' => $setting->port,
                'username' => $setting->username,
                'password' => $setting->secret,
                'timeout' => self::SMTP_TIMEOUT_SECONDS,
                'local_domain' => config('mail.mailers.smtp.local_domain'),
            ],
            MailProvider::Resend => [
                'transport' => 'resend',
                'key' => $setting->secret,
            ],
        };
    }

    /**
     * Strip any stored credential from a transport error before showing or saving it.
     */
    public static function redactSecret(string $message, ?string $secret): string
    {
        if (! is_string($secret) || $secret === '') {
            return $message;
        }

        return str_replace([$secret, rawurlencode($secret)], '[redacted]', $message);
    }
}
