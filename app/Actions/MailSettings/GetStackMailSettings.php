<?php

namespace App\Actions\MailSettings;

use App\Actions\MailSettings\Data\StackMailSettingsData;
use App\Actions\Routine\Helpers\RoutineMail;
use App\Models\StackMailSetting;
use App\Models\User;

class GetStackMailSettings
{
    public function __construct(
        private readonly RoutineMail $routineMail,
    ) {}

    public function handle(User $viewer): StackMailSettingsData
    {
        $stackId = (int) $viewer->stack_id;
        $setting = StackMailSetting::query()->where('stack_id', $stackId)->first();

        return StackMailSettingsData::fromModel(
            setting: $setting,
            sharedMailerAvailable: $this->routineMail->isServerMailerAvailable(),
            sharedDailyLimit: $this->routineMail->sharedDailyLimit(),
            sharedSentToday: $this->routineMail->sharedSentToday($stackId),
        );
    }
}
