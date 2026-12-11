<?php

namespace Database\Factories;

use App\Enums\EmailNotificationMode;
use App\Models\User;
use App\Models\UserNotificationSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserNotificationSetting>
 */
class UserNotificationSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'email_assigned' => false,
            'email_mentioned' => false,
            'email_replied' => false,
            'email_agent_waiting' => false,
            'email_mode' => EmailNotificationMode::Batched,
            'digest_hour' => UserNotificationSetting::DEFAULT_DIGEST_HOUR,
            'digest_timezone' => UserNotificationSetting::DEFAULT_DIGEST_TIMEZONE,
            'last_digest_sent_at' => null,
        ];
    }

    public function allEnabled(): static
    {
        return $this->state([
            'email_assigned' => true,
            'email_mentioned' => true,
            'email_replied' => true,
            'email_agent_waiting' => true,
        ]);
    }

    public function dailyDigest(int $hour = 8, string $timezone = 'UTC'): static
    {
        return $this->state([
            'email_mode' => EmailNotificationMode::DailyDigest,
            'digest_hour' => $hour,
            'digest_timezone' => $timezone,
        ]);
    }
}
