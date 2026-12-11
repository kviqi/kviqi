<?php

namespace App\Actions\MailSettings;

use App\Actions\MailSettings\Data\StackMailSettingsData;
use App\Actions\MailSettings\Helpers\BuildStackMailer;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Routine\Helpers\RoutineMail;
use App\Mail\StackMailTest;
use App\Models\StackMailSetting;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SendTestStackMail
{
    public function __construct(
        private readonly BuildStackMailer $buildStackMailer,
        private readonly RoutineMail $routineMail,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Send a test email to the signed-in admin using the stack's saved mail settings and mark
     * them verified when delivery succeeds.
     *
     * @throws ValidationException when no usable settings are saved or sending fails
     */
    public function handle(User $actor): StackMailSettingsData
    {
        $stackId = (int) $actor->stack_id;
        $setting = StackMailSetting::query()->where('stack_id', $stackId)->first();

        if ($setting === null || ! $setting->isUsable()) {
            throw ValidationException::withMessages([
                'test' => ['Save usable mail settings before sending a test email.'],
            ]);
        }

        $actor->loadMissing('stack');
        $stackName = $actor->stack->name ?? (string) config('app.name');

        $fromName = filled($setting->from_name) ? (string) $setting->from_name : (string) config('mail.from.name');

        try {
            $this->buildStackMailer->send(
                $setting,
                $actor->email,
                new StackMailTest($stackName, $setting->provider->label(), $setting->from_address, $fromName),
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $message = Str::limit(
                BuildStackMailer::redactSecret($exception->getMessage(), $setting->secret),
                220,
            );

            throw ValidationException::withMessages([
                'test' => ['Could not send test email: '.$message],
            ]);
        }

        $setting->update(['verified_at' => now()]);
        $this->broadcastStackChange->forUser($actor, 'mail_settings');

        return StackMailSettingsData::fromModel(
            setting: $setting->fresh(),
            sharedMailerAvailable: $this->routineMail->isServerMailerAvailable(),
            sharedDailyLimit: $this->routineMail->sharedDailyLimit(),
            sharedSentToday: $this->routineMail->sharedSentToday($stackId),
        );
    }
}
