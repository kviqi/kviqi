<?php

namespace App\Actions\AgentRun;

use App\Actions\Activity\Helpers\NotifyActivity;
use App\Actions\AgentQuestion\Helpers\SettleAskingRun;
use App\Actions\AgentQuestion\Helpers\SettlePlanningRun;
use App\Actions\Conversation\Helpers\PostConversationMessage;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Actions\Todo\CreateTodoFromComment;
use App\Actions\Todo\Data\CreateTodoFromCommentData;
use App\Enums\ActivityKind;
use App\Enums\AgentRunPurpose;
use App\Enums\AgentRunStatus;
use App\Enums\TaskCommentAgentKind;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PostAgentRunResult
{
    public function __construct(
        private readonly SettleAskingRun $settleAskingRun,
        private readonly SettlePlanningRun $settlePlanningRun,
        private readonly CreateTaskComment $createTaskComment,
        private readonly NotifyActivity $notifyActivity,
        private readonly CreateTodoFromComment $createTodoFromComment,
        private readonly PostConversationMessage $postConversationMessage,
    ) {}

    /**
     * Put a finished run's result on its task, as a comment from the agent that the run
     * keeps as `result_comment_id`, and give the person who started it a todo so they know it is ready. A run started
     * by a mention answers in that comment's thread, which tells the people in it; one started by
     * assigning the agent tells the person who assigned it. A run started from a conversation,
     * by a reply or a follow-up, answers in that conversation instead, with no comment or todo.
     * A run that asked a question on its task posts nothing more when it succeeds
     * (`SettleAskingRun` tells its person, or starts it again on an early answer); one that
     * asked and then failed also reports its failure as usual, and its question still waits.
     * A planning run that succeeded posts its plan, or its answer in the plan's thread, with no
     * note or todo of its own: `SettlePlanningRun` takes it from there. One that failed reports
     * its failure as usual.
     */
    public function handle(AiRun $run): void
    {
        $conversation = $run->conversation()->withoutGlobalScope('stack')->first();
        $task = $run->task;

        if ($conversation === null && $task === null) {
            return;
        }

        $agent = AiAgent::withTrashed()->with('user')->findOrFail($run->agent_id);

        if ($run->asked_comment_id !== null && $task !== null) {
            $this->settleAskingRun->handle($run, $agent, $task);

            if ($run->status !== AgentRunStatus::Failed) {
                return;
            }
        }

        if ($conversation !== null) {
            $this->postConversationMessage->handle($conversation, $agent->user, $this->resultBody($run), task: $task, run: $run);

            return;
        }

        DB::transaction(function () use ($run, $task, $agent): void {
            $planned = $run->purpose === AgentRunPurpose::Plan && $run->status === AgentRunStatus::Succeeded;

            $comment = $this->createTaskComment->create($agent->user, $task, CreateTaskCommentData::from([
                'body' => $this->resultBody($run, failureHint: ' Open the run\'s steps in this task\'s conversation for the details.'),
                'parent_public_id' => $this->threadRootPublicId($run),
            ]), $planned && $run->comment_id === null ? TaskCommentAgentKind::Plan : null);

            $run->update(['result_comment_id' => $comment->id]);

            if ($run->purpose === AgentRunPurpose::Plan) {
                $this->settlePlanningRun->handle($run, $agent, $task, $planned ? $comment : null);

                if ($planned) {
                    return;
                }
            }

            $requester = User::query()->find($run->requested_by);

            if ($requester === null) {
                return;
            }

            $todo = $run->routine_id === null
                ? $this->createTodoFromComment->handle(
                    $requester,
                    $comment,
                    CreateTodoFromCommentData::from([
                        'title' => Str::limit("{$agent->name} on: {$task->title}", 255, ''),
                    ]),
                )
                : null;

            if ($run->comment_id === null) {
                $failed = $run->status === AgentRunStatus::Failed;
                $this->notifyActivity->handle(
                    [$requester],
                    $agent->user,
                    $failed ? ActivityKind::AgentFailed : ActivityKind::AgentFinished,
                    $task,
                    $failed ? "{$agent->name} couldn't finish {$task->title}" : "{$agent->name} finished {$task->title}",
                    $comment->body,
                    $todo === null ? null : Todo::query()->where('public_id', $todo->public_id)->value('id'),
                );
            }
        });
    }

    /**
     * The root of the thread the run was tagged in, or null to post at the top level
     * when the run did not come from a comment or the thread is gone.
     */
    private function threadRootPublicId(AiRun $run): ?string
    {
        if ($run->comment_id === null) {
            return null;
        }

        $comment = $run->comment()->withTrashed()->first(['id', 'parent_id']);

        return $comment === null
            ? null
            : TaskComment::query()->whereKey($comment->threadRootId())->value('public_id');
    }

    /**
     * What the agent says when the run ends: its summary, or that it could not finish. It links
     * the pull request the run opened, if any.
     */
    private function resultBody(AiRun $run, string $failureHint = ''): string
    {
        if ($run->status === AgentRunStatus::Succeeded) {
            $summary = $run->summary ?: 'I finished, but I have nothing to add.';

            if ($run->pull_request_url === null) {
                return $summary;
            }

            $link = "\n\nPull request: {$run->pull_request_url}";

            return Str::limit($summary, CreateTaskCommentData::MAX_BODY_LENGTH - mb_strlen($link), '').$link;
        }

        return ($run->error_code ? "I couldn't finish this ({$run->error_code})." : "I couldn't finish this.").$failureHint;
    }
}
