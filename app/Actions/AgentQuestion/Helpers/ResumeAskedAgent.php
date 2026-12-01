<?php

namespace App\Actions\AgentQuestion\Helpers;

use App\Actions\AgentRun\Helpers\QueueAgentRun;
use App\Enums\TaskAgentState;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\AiTaskAgentState;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ResumeAskedAgent
{
    /**
     * What an agent is asked when the person answered its question.
     */
    public const string PROMPT = 'You asked a question on this task and got an answer in the thread. Carry on with the task.';

    public function __construct(
        private readonly QueueAgentRun $queueAgentRun,
    ) {}

    /**
     * When a reply answers an agent's question on the task, or talks through its plan, in that
     * comment's thread and by the person it waits for: while the agent's run is still going, keep
     * the latest answer for when it ends (`resumeEarlyAnswer()`); otherwise start the agent again,
     * once the comment is committed. Anyone else's reply, a top-level comment, or an agent's, is
     * an ordinary comment. A reply that also tags the agent is answered by that tag's run
     * (`StartMentionedAgents`).
     *
     * @param  Collection<int, User>  $mentionedUsers  the people and agents the comment tags
     */
    public function handle(User $author, Task $task, TaskComment $comment, Collection $mentionedUsers): void
    {
        if ($comment->parent_id === null || ! $author->isPerson()) {
            return;
        }

        $state = AiTaskAgentState::query()
            ->withoutGlobalScope('stack')
            ->with('agent:id,user_id')
            ->where('task_id', $task->id)
            ->where('comment_id', $comment->parent_id)
            ->whereIn('state', [TaskAgentState::WaitingForAnswer, TaskAgentState::Planning])
            ->where('waiting_for_user_id', $author->id)
            ->first();

        if ($state === null || $mentionedUsers->contains('id', $state->agent->user_id)) {
            return;
        }

        if ($state->hasActiveRun()) {
            $state->update(['answer_comment_id' => $comment->id]);

            return;
        }

        DB::afterCommit(fn () => $this->resume($state, $author, $task, $comment));
    }

    /**
     * The agent's run on the task has ended: start it again on a comment for it that came while
     * the run was going, if any (`handle()`, `QueueAgentRun::onTask()`). Returns whether it did.
     */
    public function resumeEarlyAnswer(AiRun $run, Task $task): bool
    {
        $state = AiTaskAgentState::query()
            ->withoutGlobalScope('stack')
            ->with('answer.user')
            ->where('run_id', $run->id)
            ->whereNotNull('answer_comment_id')
            ->first();

        if ($state?->answer === null) {
            return false;
        }

        $this->resume($state, $state->answer->user, $task, $state->answer);

        return true;
    }

    /**
     * Start the agent again on the task, with the thread up to the answer. While it plans the
     * task, it answers in the thread and keeps planning (`QueueAgentRun::onTask()`). Otherwise
     * it forgets the question and starts the way the asking run started: one that answered a
     * tagged comment answers in the thread, and one from an assignment or a lane works on the
     * task. An agent the person may no longer run only forgets the question.
     */
    public function resume(AiTaskAgentState $state, User $author, Task $task, TaskComment $answer): ?AiRun
    {
        $agent = AiAgent::query()->usableBy($author)->find($state->agent_id);

        if ($state->state === TaskAgentState::Planning) {
            return $agent === null ? null : $this->queueAgentRun->onTask($author, $agent, $task, self::PROMPT, $answer);
        }

        if (AiTaskAgentState::query()->withoutGlobalScope('stack')->whereKey($state->id)->delete() === 0 || $agent === null) {
            return null;
        }

        $askedFromComment = $state->run_id !== null
            && AiRun::query()->withoutGlobalScope('stack')->whereKey($state->run_id)->whereNotNull('comment_id')->exists();

        return $askedFromComment
            ? $this->queueAgentRun->onTask($author, $agent, $task, self::PROMPT, $answer)
            : $this->queueAgentRun->continueOnTask($author, $agent, $task, self::PROMPT, $answer);
    }
}
