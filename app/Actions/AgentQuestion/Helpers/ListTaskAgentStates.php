<?php

namespace App\Actions\AgentQuestion\Helpers;

use App\Actions\AgentQuestion\Data\TaskAgentStateData;
use App\Models\AiTaskAgentState;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;

class ListTaskAgentStates
{
    /**
     * Where each agent is with the task between runs, such as waiting for an answer, oldest first.
     * A question or plan whose comment was deleted doesn't count; an agent still making its first
     * plan has no comment yet.
     *
     * @return Collection<int, TaskAgentStateData>
     */
    public function handle(Task $task, ?User $viewer): Collection
    {
        return AiTaskAgentState::query()
            ->withoutGlobalScope('stack')
            ->with(['agent.user', 'comment:id,public_id', 'waitingFor:id,name'])
            ->where('task_id', $task->id)
            ->where(fn ($states) => $states->whereNull('comment_id')->orWhereHas('comment'))
            ->orderBy('id')
            ->get()
            ->map(fn (AiTaskAgentState $state): TaskAgentStateData => TaskAgentStateData::fromModel($state, $viewer));
    }
}
