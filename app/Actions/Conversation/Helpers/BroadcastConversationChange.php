<?php

namespace App\Actions\Conversation\Helpers;

use App\Actions\Container\Helpers\ContainerViewer;
use App\Actions\Realtime\BroadcastUserChange;
use App\Models\Conversation;
use App\Models\ConversationParticipant;

/**
 * Tells the people in a conversation to refresh it and their inbox. Conversations are private,
 * so each person gets a hint on their own channel; agents have no inbox to refresh.
 */
class BroadcastConversationChange
{
    /**
     * A change to the conversation that moves the inbox: a new message, a rename, someone leaving.
     * Reloading it marks the open conversation read.
     */
    public const string CONVERSATION = 'conversation';

    /**
     * A change to messages already there, such as a reaction or an edit. It reloads only the
     * open conversation's messages: not the inbox, and it marks nothing read.
     */
    public const string MESSAGES = 'conversation_messages';

    /**
     * A task was made from a message in the conversation. It reloads only the open
     * conversation's "Tasks from this chat", and marks nothing read.
     */
    public const string TASKS = 'conversation_tasks';

    /**
     * The tasks a chat is about changed (`UpdateChatTasks`). It reloads the chat's context tasks
     * and the lists that count them, and marks nothing read.
     */
    public const string ATTACHED_TASKS = 'conversation_attached_tasks';

    public function __construct(
        private readonly BroadcastUserChange $broadcastUserChange,
        private readonly ContainerViewer $containerViewer,
    ) {}

    /**
     * @param  self::CONVERSATION|self::MESSAGES|self::TASKS|self::ATTACHED_TASKS  $subject
     */
    public function handle(Conversation $conversation, string $subject = self::CONVERSATION): void
    {
        $this->toPeople($conversation, $this->peopleIn($conversation), $subject);
    }

    /**
     * The people in the conversation, read before a change that removes some of them.
     *
     * @return list<int>
     */
    public function peopleIn(Conversation $conversation): array
    {
        $participants = ConversationParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->people()
            ->with('user:id,stack_id,stack_role,is_admin')
            ->get(['id', 'user_id']);

        if (
            $conversation->isGroup()
            && $participants->contains(fn (ConversationParticipant $participant): bool => $participant->user->isGuest())
        ) {
            $container = $conversation->container_id !== null
                ? $conversation->container()->withoutGlobalScope('stack')->first(['id', 'stack_id', 'visibility'])
                : null;
            $participants = $participants->filter(
                fn (ConversationParticipant $participant): bool => ! $participant->user->isGuest()
                    || ($container !== null && $this->containerViewer->allows($participant->user, $container)),
            );
        }

        return array_values($participants
            ->pluck('user_id')
            ->map(fn (mixed $userId): int => (int) $userId)
            ->all());
    }

    /**
     * @param  list<int>  $userIds
     * @param  self::CONVERSATION|self::MESSAGES|self::TASKS|self::ATTACHED_TASKS  $subject
     */
    public function toPeople(Conversation $conversation, array $userIds, string $subject = self::CONVERSATION): void
    {
        foreach ($userIds as $userId) {
            $this->broadcastUserChange->handle($userId, $subject, $conversation->public_id);
        }
    }
}
