<?php

namespace App\Actions\Conversation\Helpers;

use App\Actions\Shared\Helpers\FindGroupMentions;
use App\Actions\Shared\Helpers\FindTypedMentions;
use App\Enums\ConversationKind;
use App\Enums\ConversationNotifications;
use App\Enums\GroupMention;
use App\Events\UserNotified;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Pops a new message up for the people in the conversation, as each of them chose: every
 * message, only ones that tag them, or none. A group tag (`@everyone`, or `@channel` in a
 * channel) tags each of them. The author and agents get nothing.
 */
class NotifyConversationMessage
{
    private const int EXCERPT_LENGTH = 140;

    public function __construct(
        private readonly FindTypedMentions $findTypedMentions,
        private readonly FindGroupMentions $findGroupMentions,
    ) {}

    public function handle(Conversation $conversation, ConversationMessage $message, User $author): void
    {
        $recipients = ConversationParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', '!=', $author->id)
            ->where('notifications', '!=', ConversationNotifications::Muted)
            ->people()
            ->with('user:id,name,kind')
            ->get();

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

        $title = match ($conversation->kind) {
            ConversationKind::Channel => "{$author->name} in #{$conversation->title}",
            ConversationKind::Chat => "{$author->name} in {$conversation->title}",
            ConversationKind::Direct => $author->name,
        };
        $body = Str::limit($message->body, self::EXCERPT_LENGTH);
        $url = route('inbox.show', $conversation->public_id, absolute: false);

        foreach ($recipients as $recipient) {
            $isMention = $tagsEveryone || in_array($recipient->user_id, $mentionedIds, true);

            if ($recipient->notifications === ConversationNotifications::Mentions && ! $isMention) {
                continue;
            }

            broadcast(new UserNotified(
                userId: $recipient->user_id,
                key: 'conversation-'.$conversation->public_id,
                title: $title,
                body: $body,
                url: $url,
                icon: $isMention ? 'mention' : 'message',
            ));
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
}
