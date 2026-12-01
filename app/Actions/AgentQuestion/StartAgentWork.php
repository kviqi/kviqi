<?php

namespace App\Actions\AgentQuestion;

use App\Actions\AgentQuestion\Data\StartAgentWorkData;
use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Enums\TaskAgentState;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\AiTaskAgentState;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StartAgentWork
{
    /**
     * What the work run is asked, with the name of the person who planned it with the agent. Its
     * context holds the plan's thread, so "as agreed" covers the replies that changed the plan.
     */
    public const string PROMPT = 'You planned this task with %s in the comments. Do it as agreed, taking the answers you said you\'d assume for any questions nobody answered.';

    public function __construct(
        private readonly QueueAgentRun $queueAgentRun,
    ) {}

    /**
     * The person agrees to the plan an agent made for the task with them, so it does the work: a
     * work run on the task, like an assignment's, that sees the plan's thread (the plan and every
     * reply to it). That forgets the plan. Only the person the plan waits for may start it, and
     * only once there is a plan: not while the agent is still planning or answering in the thread.
     * Returns the run, which `GetAgentRun` turns into what the person sees.
     *
     * @throws ValidationException when the agent is not theirs to use, isn't planning the task
     *                             with them, or is still answering
     */
    public function handle(User $user, Task $task, StartAgentWorkData $data): AiRun
    {
        $agent = AiAgent::query()->usableBy($user)->where('public_id', $data->agent_public_id)->first();

        if ($agent === null) {
            throw ValidationException::withMessages(['agent_public_id' => ['The selected agent is not available.']]);
        }

        return DB::transaction(function () use ($user, $task, $agent): AiRun {
            $state = AiTaskAgentState::query()
                ->withoutGlobalScope('stack')
                ->where('task_id', $task->id)
                ->where('agent_id', $agent->id)
                ->where('state', TaskAgentState::Planning)
                ->where('waiting_for_user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($state === null) {
                throw ValidationException::withMessages(['agent_public_id' => ["{$agent->name} has no plan for this task waiting for you."]]);
            }

            $lastInThread = $state->comment_id === null ? null : TaskComment::query()->inThread($state->comment_id)->orderByDesc('id')->first();

            if ($lastInThread === null || $state->hasActiveRun()) {
                throw ValidationException::withMessages(['agent_public_id' => ["{$agent->name} is still working on its plan. Start the work when it has answered."]]);
            }

            return $this->queueAgentRun->continueOnTask($user, $agent, $task, sprintf(self::PROMPT, $user->name), $lastInThread);
        });
    }
}
