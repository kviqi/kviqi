<?php

namespace App\Actions\AgentRun;

use App\Actions\AgentRun\Data\CreateAgentRunData;
use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CreateAgentRun
{
    public function __construct(
        private readonly QueueAgentRun $queueAgentRun,
    ) {}

    /**
     * Queue a run of an agent on a task. It keeps a snapshot, so later edits to the agent or task do not change it.
     * A run started from a comment also keeps the thread up to that comment, and while the agent
     * plans the task it is a planning run, or none (`QueueAgentRun::onTask()`). A run started
     * without one, as `start_agent_run` does, is a deliberate work run: it forgets the agent's
     * plan for the task. Returns the run, which `GetAgentRun` turns into what the person sees.
     *
     * @return ($comment is null ? AiRun : AiRun|null)
     *
     * @throws ValidationException when this is not the person's own usable agent, or the comment is not on the task
     */
    public function handle(User $user, Task $task, CreateAgentRunData $data, ?TaskComment $comment = null): ?AiRun
    {
        $agent = AiAgent::query()
            ->usableBy($user)
            ->where('public_id', $data->agent_public_id)
            ->first();

        if ($agent === null) {
            throw ValidationException::withMessages([
                'agent_public_id' => ['The selected agent is not available.'],
            ]);
        }

        if ($comment !== null && $comment->task_id !== $task->id) {
            throw ValidationException::withMessages([
                'comment' => ['The comment is not on this task.'],
            ]);
        }

        return $this->queueAgentRun->onTask($user, $agent, $task, $data->prompt, $comment);
    }
}
