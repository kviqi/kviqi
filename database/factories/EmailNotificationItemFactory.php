<?php

namespace Database\Factories;

use App\Enums\EmailNotificationKind;
use App\Models\EmailNotificationItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailNotificationItem>
 */
class EmailNotificationItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'kind' => EmailNotificationKind::Mentioned,
            'title' => 'Anna mentioned you on Ship v1.0',
            'body' => 'Could you take a look at this?',
            'url' => '/tasks/AB12CD34EF',
            'actor_name' => 'Anna',
            'notification_id' => null,
            'conversation_id' => null,
            'conversation_message_id' => null,
            'approval_id' => null,
            'send_after' => now()->addMinutes(5),
            'sent_at' => null,
            'skipped_at' => null,
        ];
    }
}
