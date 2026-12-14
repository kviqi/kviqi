<?php

namespace App\Actions\Conversation\Helpers;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Actions\NotificationSettings\Helpers\QueueEmailNotification;
use App\Actions\Shared\Helpers\FindGroupMentions;
use App\Actions\Shared\Helpers\FindTypedMentions;
use App\Enums\ContainerType;
use App\Enums\ConversationKind;
use App\Enums\ConversationMessageKind;
use App\Enums\ConversationNotifications;
use App\Enums\EmailNotificationKind;
use App\Enums\GroupMention;
use App\Events\UserNotified;
use App\Models\AiApproval;
use App\Models\Container;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Pops a new message up for the people in the conversation, as each of them chose: every
 * message, only ones that tag them, or none. A group tag (`@everyone`, or `@channel` in a
 * channel) tags each of them. The author and agents get nothing. A chat that belongs to a
 * container opens where it is listed: a project's on its Ask tab, a sprint's or list's in the chat
 * panel beside its tasks, for each person who can still see the container; anything else, and such
 * a chat for someone who can't, opens in the inbox.
 */
class NotifyConversationMessage
{
    private const int EXCERPT_LENGTH = 140;

    public function __construct(
        private readonly FindTypedMentions $findTypedMentions,
        private readonly FindGroupMentions $findGroupMentions,
        private readonly ContainerViewer $containerViewer,
        private readonly QueueEmailNotification $queueEmailNotification,
    ) {}

    public function handle(Conversation $conversation, ConversationMessage $message, User $author): void
    {
        $recipients = ConversationParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', '!=', $author->id)
            ->where('notifications', '!=', ConversationNotifications::Muted)
            ->people()
            ->with('user:id,name,email,email_verified_at,kind,stack_id,stack_role,is_admin')
            ->get();

        $conversationContainer = $conversation->container_id !== null
            ? $conversation->container()->withoutGlobalScope('stack')->first(['id', 'public_id', 'type', 'stack_id', 'visibility'])
            : null;

        if ($conversation->isGroup()) {
            $recipients = $recipients
                ->filter(fn (ConversationParticipant $participant): bool => ! $participant->user->isGuest()
                    || ($conversationContainer !== null && $this->containerViewer->allows($participant->user, $conversationContainer)))
                ->values();
        }

        $container = $conversation->isChat() ? $conversationContainer : null;
        $title = match ($conversation->kind) {
            ConversationKind::Channel => "{$author->name} in #{$conversation->title}",
            ConversationKind::Chat => "{$author->name} in {$conversation->title}",
            ConversationKind::Direct => $author->name,
        };
        $body = Str::limit($message->body, self::EXCERPT_LENGTH);

        $approvalRequestedBy = $message->kind === ConversationMessageKind::Approval && $message->approval_id !== null
            ? (int) ($message->relationLoaded('approval') ? $message->approval?->requested_by : AiApproval::query()->whereKey($message->approval_id)->value('requested_by'))
            : null;

        if ($approvalRequestedBy !== null && $approvalRequestedBy > 0) {
            $approvalParticipant = $recipients->firstWhere('user_id', $approvalRequestedBy);
            $approvalUser = $approvalParticipant !== null
                ? $approvalParticipant->user
                : User::query()->find($approvalRequestedBy, ['id', 'name', 'email', 'email_verified_at', 'kind', 'stack_id', 'stack_role', 'is_admin']);

            if ($approvalUser !== null && ! $approvalUser->isGuest()) {
                $this->queueEmailNotification->forConversationMessage(
                    recipient: $approvalUser,
                    kind: EmailNotificationKind::AgentWaiting,
                    title: "{$author->name} is waiting for your approval",
                    body: $body,
                    url: $this->urlFor($conversation, $container, $approvalUser),
                    actorName: $author->name,
                    conversationId: (int) $conversation->id,
                    messageId: (int) $message->id,
                    approvalId: (int) $message->approval_id,
                );
            }
        }

        if ($recipients->isEmpty()) {
            return;
        }

        $mentionedIds = str_contains($message->body, '@')
            ? array_map(
                fn (User $user): int => $user->id,
                $this->findTypedMentions->handle($message->body, $recipients->pluck('user')),
            )
            : [];
        $tagsEveryone = $this->tagsEveryone($conversation, $message->body);

        foreach ($recipients as $recipient) {
            $isMention = $tagsEveryone || in_array($recipient->user_id, $mentionedIds, true);

            if ($recipient->notifications === ConversationNotifications::Mentions && ! $isMention) {
                continue;
            }

            $url = $this->urlFor($conversation, $container, $recipient->user);

            broadcast(new UserNotified(
                userId: $recipient->user_id,
                key: 'conversation-'.$conversation->public_id,
                title: $title,
                body: $body,
                url: $url,
                icon: $isMention ? 'mention' : 'message',
            ));

            if ($isMention && ($approvalRequestedBy === null || (int) $recipient->user_id !== $approvalRequestedBy)) {
                $mentionTitle = match ($conversation->kind) {
                    ConversationKind::Channel => "{$author->name} mentioned you in #{$conversation->title}",
                    ConversationKind::Chat => "{$author->name} mentioned you in {$conversation->title}",
                    ConversationKind::Direct => "{$author->name} mentioned you",
                };

                $this->queueEmailNotification->forConversationMessage(
                    recipient: $recipient->user,
                    kind: EmailNotificationKind::Mentioned,
                    title: $mentionTitle,
                    body: $body,
                    url: $url,
                    actorName: $author->name,
                    conversationId: (int) $conversation->id,
                    messageId: (int) $message->id,
                );
            }
        }
    }

    /**
     * `@everyone` tags everyone in a chat or channel, and `@channel` does the same in a channel.
     */
    private function tagsEveryone(Conversation $conversation, string $body): bool
    {
        $groups = $this->findGroupMentions->handle($body);

        return in_array(GroupMention::Everyone, $groups, true)
            || ($conversation->kind === ConversationKind::Channel && in_array(GroupMention::Channel, $groups, true));
    }

    /**
     * Where the recipient opens the conversation: its container's page when they can see it,
     * else the inbox, which opens any conversation they are in.
     */
    private function urlFor(Conversation $conversation, ?Container $container, User $recipient): string
    {
        if ($container === null || ! $this->containerViewer->allows($recipient, $container)) {
            return route('inbox.show', $conversation->public_id, absolute: false);
        }

        return $container->type === ContainerType::Project
            ? route('containers.ask.show', ['container' => $container->public_id, 'chat' => $conversation->public_id], absolute: false)
            : route('containers.tasks', ['container' => $container->public_id, 'chat' => $conversation->public_id], absolute: false);
    }
}
