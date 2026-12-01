<?php

namespace App\Actions\Conversation\Helpers;

use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Enums\AgentRunStatus;
use App\Models\AiRun;
use App\Models\Conversation;

/**
 * After a message is edited or deleted, a run in the conversation that no runtime has claimed
 * yet gets the conversation as it is now. A run that is already running keeps what it started with.
 */
class RefreshQueuedConversationRuns
{
    public function __construct(
        private readonly QueueAgentRun $queueAgentRun,
    ) {}

    public function handle(Conversation $conversation): void
    {
        $queuedRuns = $conversation->runs()
            ->withoutGlobalScope('stack')
            ->where('status', AgentRunStatus::Queued)
            ->get();

        if ($queuedRuns->isEmpty()) {
            return;
        }

        $thread = $this->queueAgentRun->conversationThread($conversation);

        $queuedRuns->each(fn (AiRun $run) => $this->queueAgentRun->refreshQueuedConversationThread($run, $conversation, $thread));
    }
}
