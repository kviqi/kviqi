<?php

namespace App\Actions\Conversation\Helpers;

use App\Enums\ConversationMessageKind;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PostConversationMessage
{
    public function __construct(
        private readonly GenerateConversationMessagePublicId $generateConversationMessagePublicId,
        private readonly BroadcastConversationChange $broadcastConversationChange,
        private readonly NotifyConversationMessage $notifyConversationMessage,
    ) {}

    /**
     * Add a message to a conversation, in one transaction. The author has read everything up to it,
     * every person in the conversation gets a hint to refresh their inbox, and the message pops up
     * for those who chose to see it.
     * It never starts a run: only `ReplyToConversation` does, for a person's reply.
     */
    public function handle(
        Conversation $conversation,
        User $author,
        string $body,
        ConversationMessageKind $kind = ConversationMessageKind::Message,
        ?Task $task = null,
        ?AiRun $run = null,
        ?AiApproval $approval = null,
    ): ConversationMessage {
        $message = DB::transaction(function () use ($conversation, $author, $body, $kind, $task, $run, $approval): ConversationMessage {
            $message = ConversationMessage::create([
                'public_id' => $this->generateConversationMessagePublicId->handle(),
                'conversation_id' => $conversation->id,
                'user_id' => $author->id,
                'task_id' => $task?->id,
                'run_id' => $run?->id,
                'approval_id' => $approval?->id,
                'kind' => $kind,
                'body' => $body,
            ]);

            $conversation->touch();

            ConversationParticipant::query()
                ->where('conversation_id', $conversation->id)
                ->where('user_id', $author->id)
                ->update(['last_read_message_id' => $message->id]);

            return $message;
        });

        $this->broadcastConversationChange->handle($conversation);
        $this->notifyConversationMessage->handle($conversation, $message, $author);

        return $message->setRelations([
            'conversation' => $conversation,
            'author' => $author,
            'task' => $task,
            'approval' => $approval,
        ]);
    }
}
