<?php

namespace App\Policies;

use App\Models\AiRun;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class AiRunPolicy
{
    /**
     * Anyone who can see the task can see its runs. Without a task, only the requester can.
     * A run that answers in a conversation is as private as the conversation: only its
     * requester sees it, even when it is about a task. `AiRun::viewableBy()` is the same rule
     * for a query of runs. Someone who doesn't see agent runs, a guest, sees only runs they
     * requested themselves.
     */
    public function view(User $user, AiRun $run): bool
    {
        if ((int) $run->stack_id !== (int) $user->stack_id) {
            return false;
        }

        if ($run->conversation_id !== null || ! $user->seesAgentRuns()) {
            return (int) $run->requested_by === (int) $user->id;
        }

        $task = $run->task;

        return $task !== null
            ? Gate::forUser($user)->allows('view', $task)
            : (int) $run->requested_by === (int) $user->id;
    }

    /**
     * Anyone who can see a run can cancel it.
     */
    public function cancel(User $user, AiRun $run): bool
    {
        return $this->view($user, $run);
    }
}
