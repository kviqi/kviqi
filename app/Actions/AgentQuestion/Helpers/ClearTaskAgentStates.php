<?php

namespace App\Actions\AgentQuestion\Helpers;

use App\Enums\TaskAgentState;
use App\Models\AiTaskAgentState;

class ClearTaskAgentStates
{
    /**
     * Forget where these agents were with the task, such as waiting for an answer: they were
     * removed from it, their run on it was cancelled, or a new run of theirs started on it. A
     * cancelled run keeps a plan already posted (`$keepPostedPlan`): only cancelling the first
     * planning run, before there is a plan, forgets it.
     *
     * @param  array<int, int>  $agentIds
     */
    public function handle(int $taskId, array $agentIds, bool $keepPostedPlan = false): void
    {
        if ($agentIds === []) {
            return;
        }

        AiTaskAgentState::query()
            ->withoutGlobalScope('stack')
            ->where('task_id', $taskId)
            ->whereIn('agent_id', $agentIds)
            ->when($keepPostedPlan, fn ($states) => $states->where(fn ($unposted) => $unposted->where('state', '!=', TaskAgentState::Planning)->orWhereNull('comment_id')))
            ->delete();
    }

    /**
     * Forget the question or plan this comment asked or made: it was deleted.
     */
    public function forComment(int $commentId): void
    {
        AiTaskAgentState::query()->withoutGlobalScope('stack')->where('comment_id', $commentId)->delete();
    }
}
