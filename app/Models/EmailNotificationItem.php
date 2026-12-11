<?php

namespace App\Models;

use App\Enums\EmailNotificationKind;
use Database\Factories\EmailNotificationItemFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One pending, sent or skipped notification queued for email batching or a daily digest.
 *
 * @property int $id
 * @property int $user_id
 * @property EmailNotificationKind $kind
 * @property string $title
 * @property string|null $body
 * @property string $url
 * @property string|null $actor_name
 * @property string|null $notification_id
 * @property int|null $conversation_id
 * @property int|null $conversation_message_id
 * @property int|null $approval_id
 * @property Carbon|null $send_after
 * @property Carbon|null $sent_at
 * @property Carbon|null $skipped_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Table('email_notification_items')]
#[Unguarded]
class EmailNotificationItem extends Model
{
    /** @use HasFactory<EmailNotificationItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => EmailNotificationKind::class,
            'send_after' => 'datetime',
            'sent_at' => 'datetime',
            'skipped_at' => 'datetime',
        ];
    }

    /**
     * Items that have neither been emailed nor skipped yet.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('sent_at')->whereNull('skipped_at');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
