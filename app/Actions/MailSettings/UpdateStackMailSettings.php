<?php

namespace App\Actions\MailSettings;

use App\Actions\MailSettings\Data\StackMailSettingsData;
use App\Actions\MailSettings\Data\UpdateStackMailSettingsData;
use App\Actions\MailSettings\Helpers\EnsureSmtpHostAllowed;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Routine\Helpers\RoutineMail;
use App\Enums\MailProvider;
use App\Models\StackMailSetting;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class UpdateStackMailSettings
{
    public function __construct(
        private readonly EnsureSmtpHostAllowed $ensureSmtpHostAllowed,
        private readonly RoutineMail $routineMail,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Save or update the stack's outgoing mail settings for routine emails. The secret is stored
     * encrypted and kept when left blank on an update for the same provider.
     *
     * @throws ValidationException when the SMTP host is disallowed or a required secret is missing
     */
    public function handle(User $actor, UpdateStackMailSettingsData $data): StackMailSettingsData
    {
        $stackId = (int) $actor->stack_id;
        $existing = StackMailSetting::query()->where('stack_id', $stackId)->first();
        $sameProvider = $existing !== null && $existing->provider === $data->provider;

        $fromAddress = trim($data->from_address);
        $fromName = $this->nullableTrim($data->from_name);
        $providedSecret = $this->nullableTrim($data->secret);

        if ($data->provider === MailProvider::Smtp) {
            $host = trim((string) $data->host);
            $this->ensureSmtpHostAllowed->handle($host);

            $port = $data->port;
            $scheme = $this->nullableTrim($data->scheme);
            $username = $this->nullableTrim($data->username);
            $secret = $providedSecret ?? ($sameProvider && $existing->hasSecret() ? $existing->secret : null);
        } else {
            $host = null;
            $port = null;
            $scheme = null;
            $username = null;
            $secret = $providedSecret ?? ($sameProvider && $existing->hasSecret() ? $existing->secret : null);

            if ($secret === null) {
                throw ValidationException::withMessages([
                    'secret' => ['Enter your Resend API key.'],
                ]);
            }
        }

        $changed = $existing === null
            || $existing->provider !== $data->provider
            || $existing->from_address !== $fromAddress
            || $existing->from_name !== $fromName
            || $existing->host !== $host
            || $existing->port !== $port
            || $existing->scheme !== $scheme
            || $existing->username !== $username
            || $providedSecret !== null
            || $existing->isSecretUnreadable();

        $setting = StackMailSetting::query()->updateOrCreate(
            ['stack_id' => $stackId],
            [
                'provider' => $data->provider,
                'from_address' => $fromAddress,
                'from_name' => $fromName,
                'host' => $host,
                'port' => $port,
                'scheme' => $scheme,
                'username' => $username,
                'secret' => $secret,
                'verified_at' => $changed ? null : $existing->verified_at,
            ],
        );

        $this->broadcastStackChange->forUser($actor, 'mail_settings');

        return StackMailSettingsData::fromModel(
            setting: $setting,
            sharedMailerAvailable: $this->routineMail->isServerMailerAvailable(),
            sharedDailyLimit: $this->routineMail->sharedDailyLimit(),
            sharedSentToday: $this->routineMail->sharedSentToday($stackId),
        );
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
