<?php

namespace App\Actions\Task\Helpers;

use App\Actions\Task\Data\TaskSourceMessageData;
use App\Enums\ConversationKind;
use App\Models\ConversationMessage;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The chat message a task was made from, only for someone in that conversation. Everyone else,
 * platform admins and agents included, sees the task with no hint of the chat. One query, and
 * none for a task not made from a message.
 */
class TaskSourceMessageForViewer
{
    public function handle(Task $task, User $viewer): ?TaskSourceMessageData
    {
        if ($task->source_message_id === null) {
            return null;
        }

        $source = ConversationMessage::query()
            ->join('conversations', 'conversations.id', '=', 'conversation_messages.conversation_id')
            ->where('conversation_messages.id', $task->source_message_id)
            ->whereHas('conversation', fn (Builder $conversation) => $conversation->withoutGlobalScope('stack')->withParticipant($viewer))
            ->toBase()
            ->first([
                'conversation_messages.public_id as message_public_id',
                'conversations.public_id as conversation_public_id',
                'conversations.title as conversation_title',
                'conversations.kind as conversation_kind',
            ]);

        if ($source === null) {
            return null;
        }

        return new TaskSourceMessageData(
            conversation_public_id: (string) $source->conversation_public_id,
            message_public_id: (string) $source->message_public_id,
            conversation_title: $source->conversation_title !== null ? (string) $source->conversation_title : null,
            conversation_kind: ConversationKind::from((string) $source->conversation_kind),
        );
    }
}
