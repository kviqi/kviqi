<?php

namespace App\Actions\Conversation;

use App\Enums\ConversationKind;
use App\Models\AiApproval;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;

class CountUnreadMessages
{
    /**
     * How many messages in this person's inbox are unread, for the sidebar badge, as the
     * definition on `ConversationMessage` gives it, in their stack's conversations that the Chat
     * sidebar lists, so not in chats that belong to a container (`Conversation::outsideContainers()`). Two counts:
     * new messages, starting from their own participant rows (indexed on user and conversation)
     * and counting others' messages after the last one they read on the (conversation, id) index;
     * plus approvals still waiting for their decision that they already read. Their awaiting
     * approval ids are read once on the (requested_by, status, expires_at) index, and the second
     * count runs only when there are some.
     *
     * @param  list<int>|null  $awaitingApprovalIds  from `AiApproval::awaitingDecisionIdsFor($user)`, when the caller has read them already
     */
    public function handle(User $user, ?array $awaitingApprovalIds = null): int
    {
        $newCount = ConversationParticipant::query()
            ->where('conversation_participants.user_id', $user->id)
            ->join('conversations', 'conversations.id', '=', 'conversation_participants.conversation_id')
            ->where('conversations.stack_id', $user->stack_id)
            ->where(fn (Builder $outside) => $outside
                ->where('conversations.kind', '!=', ConversationKind::Chat->value)
                ->orWhereNull('conversations.container_id'))
            ->when($user->isGuest(), fn (Builder $guestQuery) => $guestQuery->whereIn(
                'conversations.id',
                Conversation::query()
                    ->withoutGlobalScope('stack')
                    ->where('stack_id', $user->stack_id)
                    ->withParticipant($user)
                    ->select('id'),
            ))
            ->join('conversation_messages', function (JoinClause $messages): void {
                $messages->on('conversation_messages.conversation_id', '=', 'conversation_participants.conversation_id');
            })
            ->where(ConversationMessage::isNewFor($user))
            ->count();

        $awaitingApprovalIds ??= AiApproval::awaitingDecisionIdsFor($user);

        if ($awaitingApprovalIds === []) {
            return $newCount;
        }

        return $newCount + ConversationMessage::query()
            ->awaitingDecisionAlreadyReadBy($user, $awaitingApprovalIds)
            ->whereIn('conversation_messages.conversation_id', Conversation::query()
                ->withoutGlobalScope('stack')
                ->where('stack_id', $user->stack_id)
                ->withParticipant($user)
                ->outsideContainers()
                ->select('id'))
            ->count();
    }
}
