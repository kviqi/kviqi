<?php

namespace App\Actions\NotificationSettings;

use App\Actions\NotificationSettings\Data\NotificationSettingsData;
use App\Actions\Routine\Helpers\RoutineMail;
use App\Models\User;
use App\Models\UserNotificationSetting;

class GetNotificationSettings
{
    public function __construct(
        private readonly RoutineMail $routineMail,
    ) {}

    public function handle(User $user): NotificationSettingsData
    {
        $setting = UserNotificationSetting::query()->where('user_id', $user->id)->first();

        return NotificationSettingsData::fromModel($setting, $this->routineMail->isServerMailerAvailable());
    }
}
