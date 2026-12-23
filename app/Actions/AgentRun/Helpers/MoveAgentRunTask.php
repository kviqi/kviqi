<?php

namespace App\Actions\AgentRun\Helpers;

use App\Actions\AgentRun\SettleApprovedReview;
use App\Actions\GitHub\Helpers\StackGitHubToken;
use App\Actions\Task\ChangeTaskStatus;
use App\Actions\Task\Data\ChangeTaskStatusData;
use App\Actions\Task\Helpers\TaskActivityActor;
use App\Enums\AgentKind;
use App\Enums\AgentRunPurpose;
use App\Enums\AgentRunStatus;
use App\Enums\PullRequestReviewDecision;
use App\Enums\TaskActivityEvent;
use App\Jobs\SettleApprovedReviewJob;
use App\Models\AgentLaneRule;
use App\Models\AiRun;
use App\Models\AiTaskAgentState;
use App\Models\Container;
use App\Models\Status;
use App\Models\Task;
use App\Models\TaskActivityLog;
use Illuminate\Database\Eloquent\Builder;

/**
 * Moves the task an agent works on along its container's board, by the agent's lane rule there
 * (`AgentLaneRule`): into its start lane when it picks the task up, and into its done lane when it
 * finishes. A code review run's verdict, which the runtime sync keeps on the run, decides: an approval moves the task into the done lane, a
 * request for changes into the changes lane, and a review without a verdict leaves it. An agent
 * with no rule in the container moves a task it picks up into the set's first in-progress status,
 * unless it reviews code, and leaves it there when done.
 *
 * A task only moves forward, so an agent never pulls back a task someone has already moved further
 * along, except a review sending it back for changes. A reviewer sends a pull request back at most
 * `MAX_SEND_BACKS` times; after that the task stays for a person. When the stack has a GitHub token,
 * an approved task waits for its pull request's checks first (`SettleApprovedReview`). A run that
 * answers a comment or a conversation, or a routine's run that delivers to the task, leaves the
 * task where it is. The task's activity log names the agent, and the person who started the run.
 */
class MoveAgentRunTask
{
    /**
     * How many times code reviews may send one pull request back for changes.
     */
    public const int MAX_SEND_BACKS = 3;

    public function __construct(
        private readonly ChangeTaskStatus $changeTaskStatus,
        private readonly TaskActivityActor $taskActivityActor,
        private readonly StackGitHubToken $stackGitHubToken,
    ) {}

    /**
     * The agent picked the run up. A task it left in its waiting lane, carrying on after an
     * answer, moves back into its start lane.
     */
    public function started(AiRun $run): void
    {
        $board = $this->board($run);

        if ($board === null) {
            return;
        }

        [$task, $rule] = $board;
        $leavesWaitingLane = $rule->waiting_status_key !== null && $task->status?->key === $rule->waiting_status_key;

        $this->moveTo($run, $task, $rule->start_status_key, skipForwardCheck: $leavesWaitingLane);
    }

    /**
     * The run ended. Only a run that succeeded moves its task, and a code review by its verdict.
     * A run that asked a question and still waits for its answer moves it into its rule's waiting
     * lane, if it has one, and never to done; but only while nobody else has moved the task since
     * the run started, so it never pulls a task back from where a person put it. A planning run
     * that succeeded waits for its person the same way, and never moves its task to done.
     */
    public function finished(AiRun $run): void
    {
        $board = $this->board($run);

        if ($board === null) {
            return;
        }

        [$task, $rule] = $board;

        if ($run->asked_comment_id !== null || $run->purpose === AgentRunPurpose::Plan) {
            if ($this->waitsForPerson($run, $task)) {
                $this->moveTo($run, $task, $rule->waiting_status_key, skipForwardCheck: true);
            }

            return;
        }

        if ($run->status !== AgentRunStatus::Succeeded) {
            return;
        }

        if ($run->agentKind() !== AgentKind::CodeReview) {
            $this->moveTo($run, $task, $rule->done_status_key);

            return;
        }

        if ($run->review_verdict === PullRequestReviewDecision::Approved) {
            $this->finishApprovedReview($run, $task, $rule);
        } elseif ($run->review_verdict === PullRequestReviewDecision::ChangesRequested && $this->hasSendBacksLeft($run)) {
            $this->moveTo($run, $task, $rule->changes_status_key, skipForwardCheck: true);
        }
    }

    /**
     * The approved pull request can be merged, so its task moves into the done lane.
     */
    public function approved(AiRun $run): void
    {
        $board = $this->board($run);

        if ($board !== null) {
            $this->moveTo($run, $board[0], $board[1]->done_status_key);
        }
    }

    /**
     * Whether an approved task can go back when its pull request's checks fail: its agent has a
     * changes lane, and has reviewed the pull request no more than `MAX_SEND_BACKS` times.
     */
    public function canSendBack(AiRun $run): bool
    {
        $board = $this->board($run);

        return $board !== null
            && $board[0]->container->statusSet->statuses->contains('key', $board[1]->changes_status_key)
            && $this->reviewsOfPullRequest($run)->whereNotNull('review_verdict')->count() <= self::MAX_SEND_BACKS;
    }

    /**
     * Send an approved task back because its pull request's checks fail.
     */
    public function sendBack(AiRun $run): void
    {
        $board = $this->board($run);

        if ($board !== null) {
            $this->moveTo($run, $board[0], $board[1]->changes_status_key, skipForwardCheck: true);
        }
    }

    /**
     * Move the task on now, or once its pull request's checks have passed when kviqi can read them.
     */
    private function finishApprovedReview(AiRun $run, Task $task, AgentLaneRule $rule): void
    {
        if ($rule->done_status_key === null) {
            return;
        }

        if ($run->pull_request_url === null || $this->stackGitHubToken->forStack($run->stack_id) === null) {
            $this->moveTo($run, $task, $rule->done_status_key);

            return;
        }

        SettleApprovedReviewJob::dispatch($run->id, $task->status_id, now()->addMinutes(SettleApprovedReview::MAX_MINUTES));
    }

    /**
     * The run's task and its agent's lane rule, for a run that moves its task: one on a task,
     * not answering a comment or a conversation, and not a routine's.
     *
     * @return array{0: Task, 1: AgentLaneRule}|null
     */
    private function board(AiRun $run): ?array
    {
        if ($run->task_id === null || $run->comment_id !== null || $run->conversation_id !== null || $run->routine_id !== null) {
            return null;
        }

        $task = Task::query()->with(['container.statusSet.statuses', 'status'])->find($run->task_id);

        return $task?->container === null ? null : [$task, $this->ruleFor($run, $task->container)];
    }

    /**
     * Move the task into the lane with this key, only forward unless `$skipForwardCheck`.
     */
    private function moveTo(AiRun $run, Task $task, ?string $key, bool $skipForwardCheck = false): void
    {
        $status = $key === null ? null : $task->container->statusSet->statuses->firstWhere('key', $key);

        if ($status === null || $status->id === $task->status_id || (! $skipForwardCheck && ! $this->isFurtherAlong($status, $task->status))) {
            return;
        }

        $this->taskActivityActor->actingAs(
            $run->agent?->user,
            $run->requester,
            fn () => $this->changeTaskStatus->handle($task, ChangeTaskStatusData::from(['status_key' => $status->key])),
        );
    }

    /**
     * Whether the run leaves its agent waiting for its person: it asked, or it planned and
     * succeeded, nothing for the agent came in while it ran, and nobody else has moved the task
     * since it started.
     */
    private function waitsForPerson(AiRun $run, Task $task): bool
    {
        return ($run->asked_comment_id !== null || $run->status === AgentRunStatus::Succeeded)
            && $this->stillWaits($run)
            && ! $this->movedByOthersSince($run, $task);
    }

    /**
     * Whether the run's question or plan still waits for the person, and nothing for the agent
     * came in while it ran.
     */
    private function stillWaits(AiRun $run): bool
    {
        return AiTaskAgentState::query()
            ->withoutGlobalScope('stack')
            ->where('run_id', $run->id)
            ->whereNull('answer_comment_id')
            ->exists();
    }

    /**
     * Whether someone other than the run's agent changed the task's status since the run started.
     */
    private function movedByOthersSince(AiRun $run, Task $task): bool
    {
        return TaskActivityLog::query()
            ->where('task_id', $task->id)
            ->where('event', TaskActivityEvent::StatusChanged)
            ->where('created_at', '>=', $run->created_at)
            ->where(fn ($log) => $log->whereNull('user_id')->orWhere('user_id', '!=', $run->agent?->user_id))
            ->exists();
    }

    /**
     * The agent's rule in the container, or the default for an agent without one.
     */
    private function ruleFor(AiRun $run, Container $container): AgentLaneRule
    {
        return $container->agentLaneRules()->where('agent_id', $run->agent_id)->first()
            ?? AgentLaneRule::defaultFor($container, $run->agentKind());
    }

    /**
     * Whether reviews of this run's pull request, this one included, have asked for changes no
     * more than `MAX_SEND_BACKS` times.
     */
    private function hasSendBacksLeft(AiRun $run): bool
    {
        return $this->reviewsOfPullRequest($run)
            ->where('review_verdict', PullRequestReviewDecision::ChangesRequested)
            ->count() <= self::MAX_SEND_BACKS;
    }

    /**
     * The runs on the task for this run's pull request.
     *
     * @return Builder<AiRun>
     */
    private function reviewsOfPullRequest(AiRun $run): Builder
    {
        return AiRun::query()
            ->withoutGlobalScope('stack')
            ->where('task_id', $run->task_id)
            ->where('pull_request_url', $run->pull_request_url);
    }

    private function isFurtherAlong(Status $target, ?Status $current): bool
    {
        return $current === null || [$target->sort_order, $target->id] > [$current->sort_order, $current->id];
    }
}
