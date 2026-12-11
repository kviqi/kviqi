<?php

namespace App\Actions\MailSettings;

use App\Actions\MailSettings\Data\StackMailSettingsData;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Routine\Helpers\RoutineMail;
use App\Models\StackMailSetting;
use App\Models\User;

class ClearStackMailSettings
{
    public function __construct(
        private readonly RoutineMail $routineMail,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Remove the stack's own mail settings so routine emails fall back to the shared sender.
     */
    public function handle(User $actor): StackMailSettingsData
    {
        $stackId = (int) $actor->stack_id;
        StackMailSetting::query()->where('stack_id', $stackId)->delete();

        $this->broadcastStackChange->forUser($actor, 'mail_settings');

        return StackMailSettingsData::fromModel(
            setting: null,
            sharedMailerAvailable: $this->routineMail->isServerMailerAvailable(),
            sharedDailyLimit: $this->routineMail->sharedDailyLimit(),
            sharedSentToday: $this->routineMail->sharedSentToday($stackId),
        );
    }
}
