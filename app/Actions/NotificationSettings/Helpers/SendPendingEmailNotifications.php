<?php

namespace App\Actions\NotificationSettings\Helpers;

use App\Actions\Routine\Helpers\RoutineMail;
use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Enums\AgentApprovalStatus;
use App\Enums\EmailNotificationMode;
use App\Mail\ActivityDigestEmail;
use App\Models\AiApproval;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\EmailNotificationItem;
use App\Models\Task;
use App\Models\User;
use App\Models\UserNotificationSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Evaluates a person's pending email notification items, skips anything already seen in the app,
 * turned off, or whose source access was revoked, and sends the remaining items in a single
 * batched or daily digest email.
 */
class SendPendingEmailNotifications
{
    public const int MAX_ITEMS_PER_EMAIL = 50;

    public const int UNSUBSCRIBE_LINK_DAYS = 30;

    private const int LOCK_SECONDS = 60;

    public function __construct(
        private readonly RoutineMail $routineMail,
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
    ) {}

    /**
     * Send pending unseen notifications for `$user`, returning how many items were emailed.
     */
    public function handle(User $user, bool $isDigest = false): int
    {
        if (! $user->isPerson() || ! $user->hasStack() || ! $user->hasVerifiedEmail() || blank($user->email)) {
            EmailNotificationItem::query()->where('user_id', $user->id)->pending()->update(['skipped_at' => now()]);

            return 0;
        }

        if (! $this->routineMail->isServerMailerAvailable()) {
            return 0;
        }

        $lock = Cache::lock("email-notifications:user:{$user->id}", self::LOCK_SECONDS);

        if (! $lock->get()) {
            return 0;
        }

        try {
            return $this->deliverLocked($user, $isDigest);
        } finally {
            $lock->release();
        }
    }

    private function deliverLocked(User $user, bool $isDigest): int
    {
        $setting = UserNotificationSetting::query()->where('user_id', $user->id)->first();

        if ($setting === null || ! $setting->hasAnyEnabled()) {
            EmailNotificationItem::query()->where('user_id', $user->id)->pending()->update(['skipped_at' => now()]);

            return 0;
        }

        if (! $isDigest && $setting->email_mode !== EmailNotificationMode::Batched) {
            return 0;
        }

        if ($isDigest && $setting->email_mode !== EmailNotificationMode::DailyDigest) {
            return 0;
        }

        /** @var list<EmailNotificationItem> $claimedItems */
        $claimedItems = DB::transaction(function () use ($user, $setting): array {
            $pending = EmailNotificationItem::query()
                ->where('user_id', $user->id)
                ->pending()
                ->orderBy('id')
                ->limit(self::MAX_ITEMS_PER_EMAIL)
                ->lockForUpdate()
                ->get();

            if ($pending->isEmpty()) {
                return [];
            }

            $notificationIds = [];
            $conversationIds = [];
            $messageIds = [];
            $approvalIds = [];

            foreach ($pending as $item) {
                if ($item->notification_id !== null) {
                    $notificationIds[] = $item->notification_id;
                }

                if ($item->conversation_id !== null) {
                    $conversationIds[] = (int) $item->conversation_id;
                }

                if ($item->conversation_message_id !== null) {
                    $messageIds[] = (int) $item->conversation_message_id;
                }

                if ($item->approval_id !== null) {
                    $approvalIds[] = (int) $item->approval_id;
                }
            }

            $notificationIds = array_values(array_unique($notificationIds));
            $conversationIds = array_values(array_unique($conversationIds));
            $messageIds = array_values(array_unique($messageIds));
            $approvalIds = array_values(array_unique($approvalIds));

            $unreadNotifications = $this->unreadAccessibleNotificationIds($user, $notificationIds);
            $participantReadMarkers = $this->participantReadMarkers($user, $conversationIds);
            $existingMessages = $this->existingMessageIds($messageIds);
            $pendingApprovals = $this->pendingApprovalIds($user, $approvalIds);

            $skipIds = [];
            $sendItems = [];

            foreach ($pending as $item) {
                if (
                    ! $setting->allows($item->kind)
                    || $this->shouldSkip($item, $unreadNotifications, $participantReadMarkers, $existingMessages, $pendingApprovals)
                ) {
                    $skipIds[] = (int) $item->id;

                    continue;
                }

                $sendItems[] = $item;
            }

            if ($skipIds !== []) {
                EmailNotificationItem::query()->whereIn('id', $skipIds)->pending()->update(['skipped_at' => now()]);
            }

            if ($sendItems === []) {
                return [];
            }

            $sendIds = array_map(static fn (EmailNotificationItem $item): int => (int) $item->id, $sendItems);
            EmailNotificationItem::query()->whereIn('id', $sendIds)->pending()->update(['sent_at' => now()]);

            return $sendItems;
        });

        if ($claimedItems === []) {
            return 0;
        }

        $claimedIds = array_map(static fn (EmailNotificationItem $item): int => (int) $item->id, $claimedItems);
        $unsubscribeUrl = URL::temporarySignedRoute(
            'notifications.email-unsubscribe',
            now()->addDays(self::UNSUBSCRIBE_LINK_DAYS),
            ['user' => $user->id],
        );
        $settingsUrl = route('notifications-settings.edit');

        $payload = array_map(static fn (EmailNotificationItem $item): array => [
            'kind_label' => $item->kind->label(),
            'title' => $item->title,
            'body' => $item->body,
            'url' => url($item->url),
        ], $claimedItems);

        try {
            Mail::to($user->email)->send(new ActivityDigestEmail(
                recipientName: $user->name,
                items: $payload,
                isDigest: $isDigest,
                unsubscribeUrl: $unsubscribeUrl,
                settingsUrl: $settingsUrl,
            ));
        } catch (Throwable $exception) {
            EmailNotificationItem::query()->whereIn('id', $claimedIds)->update(['sent_at' => null]);

            throw $exception;
        }

        if ($isDigest) {
            $setting->update(['last_digest_sent_at' => now()]);
        }

        return count($claimedItems);
    }

    /**
     * @param  array<string, true>  $unreadNotifications
     * @param  array<int, int|null>  $participantReadMarkers  keyed by conversation_id ONLY when the user is still a participant
     * @param  array<int, true>  $existingMessages
     * @param  array<int, true>  $pendingApprovals
     */
    private function shouldSkip(
        EmailNotificationItem $item,
        array $unreadNotifications,
        array $participantReadMarkers,
        array $existingMessages,
        array $pendingApprovals,
    ): bool {
        if ($item->notification_id === null && $item->conversation_id === null && $item->approval_id === null) {
            return true;
        }

        if ($item->notification_id !== null && ! isset($unreadNotifications[$item->notification_id])) {
            return true;
        }

        if ($item->approval_id !== null && ! isset($pendingApprovals[(int) $item->approval_id])) {
            return true;
        }

        if ($item->conversation_id !== null) {
            // Missing participant row means the user was removed from the conversation or it was deleted.
            if (! array_key_exists((int) $item->conversation_id, $participantReadMarkers)) {
                return true;
            }

            if ($item->conversation_message_id === null) {
                return true;
            }

            $messageId = (int) $item->conversation_message_id;

            if (! isset($existingMessages[$messageId])) {
                return true;
            }

            $lastRead = $participantReadMarkers[(int) $item->conversation_id];

            if ($lastRead !== null && $lastRead >= $messageId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Notification IDs that still exist, are neither read nor archived, and whose task (if any)
     * the user is still allowed to see.
     *
     * @param  list<string>  $ids
     * @return array<string, true>
     */
    private function unreadAccessibleNotificationIds(User $user, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = DB::table('notifications')
            ->whereIn('id', $ids)
            ->whereNull('read_at')
            ->whereNull('archived_at')
            ->get(['id', 'task_id']);

        $taskIds = [];

        foreach ($rows as $row) {
            if ($row->task_id !== null) {
                $taskIds[] = (int) $row->task_id;
            }
        }

        $accessibleTasks = [];

        if ($taskIds !== []) {
            /** @var list<int> $visibleIds */
            $visibleIds = $this->applyVisibleTasksScope
                ->handle(Task::query()->withoutGlobalScope('stack')->whereIn('tasks.id', array_values(array_unique($taskIds))), $user)
                ->pluck('tasks.id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $accessibleTasks = array_fill_keys($visibleIds, true);
        }

        $allowed = [];

        foreach ($rows as $row) {
            if ($row->task_id !== null && ! isset($accessibleTasks[(int) $row->task_id])) {
                continue;
            }

            $allowed[(string) $row->id] = true;
        }

        return $allowed;
    }

    /**
     * Last read message ID per conversation for conversations the user STILL takes part in
     * (including guest project visibility checks).
     *
     * @param  list<int>  $conversationIds
     * @return array<int, int|null>
     */
    private function participantReadMarkers(User $user, array $conversationIds): array
    {
        if ($conversationIds === []) {
            return [];
        }

        $visibleConversationIds = $user->isGuest()
            ? Conversation::query()
                ->withoutGlobalScope('stack')
                ->whereIn('id', $conversationIds)
                ->withParticipant($user)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all()
            : $conversationIds;

        if ($visibleConversationIds === []) {
            return [];
        }

        $result = [];
        $rows = ConversationParticipant::query()
            ->where('user_id', $user->id)
            ->whereIn('conversation_id', $visibleConversationIds)
            ->get(['conversation_id', 'last_read_message_id']);

        foreach ($rows as $row) {
            $result[(int) $row->conversation_id] = $row->last_read_message_id !== null ? (int) $row->last_read_message_id : null;
        }

        return $result;
    }

    /**
     * @param  list<int>  $messageIds
     * @return array<int, true>
     */
    private function existingMessageIds(array $messageIds): array
    {
        if ($messageIds === []) {
            return [];
        }

        /** @var list<int> $rows */
        $rows = ConversationMessage::query()
            ->whereIn('id', $messageIds)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        return array_fill_keys($rows, true);
    }

    /**
     * @param  list<int>  $approvalIds
     * @return array<int, true>
     */
    private function pendingApprovalIds(User $user, array $approvalIds): array
    {
        if ($approvalIds === [] || $user->isGuest()) {
            return [];
        }

        /** @var list<int> $rows */
        $rows = AiApproval::query()
            ->whereIn('id', $approvalIds)
            ->where('status', AgentApprovalStatus::Pending)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        return array_fill_keys($rows, true);
    }
}
