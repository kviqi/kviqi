<?php

namespace App\Actions\Conversation\Helpers;

use App\Actions\AgentRun\CancelAgentRun;
use App\Enums\AgentApprovalStatus;
use App\Models\AiAgent;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\Bookmark;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Takes a person out of a chat or channel, when they leave or are removed.
 */
class RemovePersonFromConversation
{
    public function __construct(
        private readonly CancelAgentRun $cancelAgentRun,
    ) {}

    /**
     * Take the person and their agents out, and remove their bookmark of it. Their runs still
     * answering in it are stopped, since the answer would land where they can no longer read it.
     * Their todos made from its messages stay, but no longer link to messages they cannot open.
     * When no person is left, the conversation is deleted with its messages, bookmarks and tools.
     * Approvals still pending from runs in a deleted conversation expire, since the card that
     * decides them goes with it. The conversation row is locked, so two people leaving at once
     * cannot both see the other still there. Telling the others is up to the caller.
     *
     * @return bool whether the conversation was deleted because no person remains
     */
    public function handle(User $person, Conversation $conversation): bool
    {
        return DB::transaction(function () use ($person, $conversation): bool {
            Conversation::query()->withoutGlobalScope('stack')->whereKey($conversation->id)->lockForUpdate()->first(['id']);

            $agentUserIds = AiAgent::query()
                ->withoutGlobalScope('stack')
                ->withTrashed()
                ->where('owner_user_id', $person->id)
                ->whereIn('user_id', ConversationParticipant::query()->select('user_id')->where('conversation_id', $conversation->id))
                ->pluck('user_id')
                ->map(fn (mixed $userId): int => (int) $userId)
                ->all();

            ConversationParticipant::query()
                ->where('conversation_id', $conversation->id)
                ->whereIn('user_id', [(int) $person->id, ...$agentUserIds])
                ->delete();

            Bookmark::query()
                ->withoutGlobalScope('stack')
                ->where('user_id', $person->id)
                ->whereMorphedTo('bookmarkable', $conversation)
                ->delete();

            Todo::query()
                ->where('user_id', $person->id)
                ->whereIn('conversation_message_id', ConversationMessage::query()
                    ->select('id')
                    ->where('conversation_id', $conversation->id))
                ->update(['conversation_message_id' => null]);

            // Stopped after the person is out, so a cancelled run tells only who stays.
            $conversation->runs()
                ->withoutGlobalScope('stack')
                ->where('requested_by', $person->id)
                ->active()
                ->get()
                ->each(fn (AiRun $run) => $this->cancelAgentRun->handle($run));

            $peopleRemain = ConversationParticipant::query()
                ->where('conversation_id', $conversation->id)
                ->people()
                ->exists();

            if (! $peopleRemain) {
                AiApproval::query()
                    ->where('status', AgentApprovalStatus::Pending)
                    ->whereIn('run_id', AiRun::query()
                        ->withoutGlobalScope('stack')
                        ->select('id')
                        ->where('conversation_id', $conversation->id))
                    ->update([
                        'status' => AgentApprovalStatus::Expired,
                        'result_message' => 'The chat was deleted before this was decided.',
                    ]);

                Bookmark::query()->withoutGlobalScope('stack')->whereMorphedTo('bookmarkable', $conversation)->delete();

                $conversation->delete();
            }

            return ! $peopleRemain;
        });
    }
}
