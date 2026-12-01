<?php

namespace App\Actions\AgentApproval\Helpers;

use App\Actions\AgentApproval\Data\AgentApprovalData;
use App\Actions\Conversation\Helpers\PostConversationMessage;
use App\Actions\Realtime\BroadcastUserChange;
use App\Actions\Task\Helpers\VisibleTask;
use App\Enums\AgentApprovalStatus;
use App\Models\AiApproval;
use App\Models\AiRun;
use App\Models\Conversation;
use App\Models\Task;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DecidePendingApproval
{
    public function __construct(
        private readonly DescribeAgentApproval $describeAgentApproval,
        private readonly ResolveApprovalConversation $resolveApprovalConversation,
        private readonly PostConversationMessage $postConversationMessage,
        private readonly BroadcastUserChange $broadcastUserChange,
        private readonly VisibleTask $visibleTask,
        private readonly BuildAgentApprovalData $buildAgentApprovalData,
    ) {}

    /**
     * Decide a pending approval, in one transaction that holds a lock on its row, so two
     * decisions cannot both pass. The run's conversation is locked first, in the order
     * `LeaveChat` takes them, so leaving a chat and deciding one of its approvals cannot deadlock. A pending approval past its expiry is recorded as expired
     * and `$decide` is not called. Otherwise `$decide` returns the new status and result, which
     * are stored with the decider, and the agent posts the outcome in the conversation the
     * approval was posted in (the run's own, such as a chat, or the direct one), where it sees
     * it the next time it works there. It never wakes the agent. An expired approval
     * gets no message, only the usual hint so open inboxes refresh. Attributes `$decide` sets
     * on the approval, such as the tasks it created, are saved with the decision.
     *
     * @param  User  $decider  the approval's requester, as its route binding and policy checked them
     * @param  Closure(AiApproval, Task|null): array{0: AgentApprovalStatus, 1: string}  $decide  given the locked approval and its task, if it acts on one that still exists
     *
     * @throws ValidationException when it was already decided
     */
    public function handle(User $decider, AiApproval $approval, Closure $decide): AgentApprovalData
    {
        [$approval, $task] = DB::transaction(function () use ($decider, $approval, $decide): array {
            $runConversationId = $this->runConversationId($approval);
            $runConversation = $runConversationId !== null
                ? Conversation::query()->withoutGlobalScope('stack')->whereKey($runConversationId)->lockForUpdate()->first()
                : null;

            $approval = AiApproval::query()->whereKey($approval->id)->lockForUpdate()->firstOrFail();

            if ($approval->status !== AgentApprovalStatus::Pending) {
                throw ValidationException::withMessages([
                    'approval' => ['This approval is already '.$approval->status->value.'.'],
                ]);
            }

            $taskId = $approval->taskId();
            $task = $taskId !== null ? Task::query()->whereKey($taskId)->first() : null;

            if ($approval->hasLapsed()) {
                $approval->update(['status' => AgentApprovalStatus::Expired, 'result_message' => 'This approval expired before it was decided.']);
            } else {
                [$status, $resultMessage] = $decide($approval, $task);

                $approval->update([
                    'status' => $status,
                    'decided_by' => $decider->id,
                    'decided_at' => now(),
                    'result_message' => $resultMessage,
                ]);
            }

            $this->postOutcome($approval, $task, $runConversation);

            return [$approval, $task];
        });

        return $this->buildAgentApprovalData->handle($approval, $decider, $this->visibleTask->handle($decider, $task));
    }

    private function postOutcome(AiApproval $approval, ?Task $task, ?Conversation $runConversation): void
    {
        $approval->loadMissing(['requester', 'agent.user']);

        $conversation = $this->resolveApprovalConversation->handle(
            $runConversation,
            $approval->requester,
            $approval->agent->user,
        );
        $body = $this->describeAgentApproval->outcome($approval, private: $conversation->isDirect());

        if ($body === null) {
            $this->broadcastUserChange->handle($approval->requested_by, 'conversation', $conversation->public_id);

            return;
        }

        $this->postConversationMessage->handle($conversation, $approval->agent->user, $body, task: $task);
    }

    /**
     * The conversation the run that proposed it answers in, if any. The approval message
     * went there, so its outcome follows.
     */
    private function runConversationId(AiApproval $approval): ?int
    {
        $conversationId = AiRun::query()->withoutGlobalScope('stack')->whereKey($approval->run_id)->value('conversation_id');

        return $conversationId !== null ? (int) $conversationId : null;
    }
}
