<?php

namespace App\Models;

use App\Enums\EmailNotificationKind;
use App\Enums\EmailNotificationMode;
use Database\Factories\UserNotificationSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A person's opt-in email notification preferences. Everything defaults to off.
 *
 * @property int $id
 * @property int $user_id
 * @property bool $email_assigned
 * @property bool $email_mentioned
 * @property bool $email_replied
 * @property bool $email_agent_waiting
 * @property EmailNotificationMode $email_mode
 * @property int $digest_hour
 * @property string $digest_timezone
 * @property Carbon|null $last_digest_sent_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('user_notification_settings')]
#[Unguarded]
class UserNotificationSetting extends Model
{
    /** @use HasFactory<UserNotificationSettingFactory> */
    use HasFactory;

    public const int DEFAULT_DIGEST_HOUR = 8;

    public const string DEFAULT_DIGEST_TIMEZONE = 'UTC';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_assigned' => 'boolean',
            'email_mentioned' => 'boolean',
            'email_replied' => 'boolean',
            'email_agent_waiting' => 'boolean',
            'email_mode' => EmailNotificationMode::class,
            'digest_hour' => 'integer',
            'last_digest_sent_at' => 'datetime',
        ];
    }

    /**
     * Whether the person opted into email notifications for this kind.
     */
    public function allows(EmailNotificationKind $kind): bool
    {
        return match ($kind) {
            EmailNotificationKind::Assigned => $this->email_assigned,
            EmailNotificationKind::Mentioned => $this->email_mentioned,
            EmailNotificationKind::Replied => $this->email_replied,
            EmailNotificationKind::AgentWaiting => $this->email_agent_waiting,
        };
    }

    /**
     * Whether any email notification kind is enabled.
     */
    public function hasAnyEnabled(): bool
    {
        return $this->email_assigned
            || $this->email_mentioned
            || $this->email_replied
            || $this->email_agent_waiting;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
