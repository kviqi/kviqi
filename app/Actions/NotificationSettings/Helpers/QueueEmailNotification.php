<?php

namespace App\Actions\NotificationSettings\Helpers;

use App\Enums\EmailNotificationKind;
use App\Enums\EmailNotificationMode;
use App\Jobs\SendEmailNotificationBatch;
use App\Models\EmailNotificationItem;
use App\Models\User;
use App\Models\UserNotificationSetting;
use App\Notifications\ActivityNotification;
use Illuminate\Support\Str;

/**
 * Queues an email notification item for a person who opted into that category. In batched mode,
 * waits a few minutes before sending so anything seen in the app is skipped and multiple alerts
 * combine into one email; in daily digest mode, holds items until the person's daily digest.
 */
class QueueEmailNotification
{
    /**
     * How long to wait before sending a batched email, so active readers skip it in-app.
     */
    public const int BATCH_DELAY_MINUTES = 5;

    /**
     * Queue an email item for a stored `ActivityNotification`, if its kind is emailable and the
     * recipient opted in.
     */
    public function forActivity(User $recipient, ActivityNotification $notification, string $notificationId): void
    {
        $kind = EmailNotificationKind::fromActivityKind($notification->kind);

        if ($kind === null) {
            return;
        }

        $this->enqueue(
            recipient: $recipient,
            kind: $kind,
            title: $notification->title,
            body: $notification->body,
            url: $notification->url,
            actorName: $notification->actorName,
            notificationId: $notificationId,
        );
    }

    /**
     * Queue an email item for a conversation mention or agent approval message, if the recipient
     * opted in.
     */
    public function forConversationMessage(
        User $recipient,
        EmailNotificationKind $kind,
        string $title,
        string $body,
        string $url,
        ?string $actorName,
        int $conversationId,
        int $messageId,
        ?int $approvalId = null,
    ): void {
        $this->enqueue(
            recipient: $recipient,
            kind: $kind,
            title: $title,
            body: $body,
            url: $url,
            actorName: $actorName,
            conversationId: $conversationId,
            conversationMessageId: $messageId,
            approvalId: $approvalId,
        );
    }

    private function enqueue(
        User $recipient,
        EmailNotificationKind $kind,
        string $title,
        ?string $body,
        string $url,
        ?string $actorName,
        ?string $notificationId = null,
        ?int $conversationId = null,
        ?int $conversationMessageId = null,
        ?int $approvalId = null,
    ): void {
        if (! $recipient->isPerson() || ! $recipient->hasVerifiedEmail() || blank($recipient->email)) {
            return;
        }

        $setting = UserNotificationSetting::query()->where('user_id', $recipient->id)->first();

        if ($setting === null || ! $setting->allows($kind)) {
            return;
        }

        $isBatched = $setting->email_mode === EmailNotificationMode::Batched;
        $hasPendingBatch = $isBatched && EmailNotificationItem::query()
            ->where('user_id', $recipient->id)
            ->pending()
            ->whereNotNull('send_after')
            ->exists();

        $sendAfter = $isBatched ? now()->addMinutes(self::BATCH_DELAY_MINUTES) : null;

        EmailNotificationItem::create([
            'user_id' => $recipient->id,
            'kind' => $kind,
            'title' => Str::limit($title, 255),
            'body' => $body,
            'url' => Str::limit($url, 500, ''),
            'actor_name' => $actorName !== null ? Str::limit($actorName, 255) : null,
            'notification_id' => $notificationId,
            'conversation_id' => $conversationId,
            'conversation_message_id' => $conversationMessageId,
            'approval_id' => $approvalId,
            'send_after' => $sendAfter,
        ]);

        if ($isBatched && ! $hasPendingBatch) {
            SendEmailNotificationBatch::dispatch($recipient->id)
                ->delay($sendAfter)
                ->afterCommit();
        }
    }
}
