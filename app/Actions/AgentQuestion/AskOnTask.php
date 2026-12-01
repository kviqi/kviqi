<?php

namespace App\Actions\AgentQuestion;

use App\Actions\AgentQuestion\Data\AskOnTaskData;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Enums\TaskAgentState;
use App\Enums\TaskCommentAgentKind;
use App\Models\AiRun;
use App\Models\AiTaskAgentState;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AskOnTask
{
    public function __construct(
        private readonly CreateTaskComment $createTaskComment,
    ) {}

    /**
     * Post a coding run's question on its task, as the agent, marked as a question, and wait for
     * the person who started the run to answer in its thread: the agent's state on the task
     * says so, replacing any question it asked there before. A run asks once. The person is told
     * when the run ends (`SettleAskingRun`), since they may answer before then.
     *
     * @param  User  $requester  the person who started the run, as `RunGatewayContext::viewer()` checked them
     * @param  Task  $task  the run's own task
     *
     * @throws ValidationException when the run has already asked
     */
    public function handle(AiRun $run, User $requester, User $agentUser, Task $task, AskOnTaskData $data): TaskComment
    {
        return DB::transaction(function () use ($run, $requester, $agentUser, $task, $data): TaskComment {
            $asked = AiRun::query()->withoutGlobalScope('stack')->whereKey($run->id)->lockForUpdate()->value('asked_comment_id');

            if ($asked !== null) {
                throw ValidationException::withMessages(['question' => ['You\'ve already asked; end your run.']]);
            }

            $comment = $this->createTaskComment->create($agentUser, $task, CreateTaskCommentData::from(['body' => $data->question]), TaskCommentAgentKind::Question);
            $run->update(['asked_comment_id' => $comment->id]);

            AiTaskAgentState::waitOn($run, TaskAgentState::WaitingForAnswer, $comment->id, $requester->id);

            return $comment;
        });
    }
}
