<?php

namespace App\Actions\AgentRun;

use App\Actions\AgentRun\Helpers\MoveAgentRunTask;
use App\Actions\PullRequest\RefreshPullRequest;
use App\Actions\Shared\Helpers\EscapeMarkdown;
use App\Actions\TaskComment\CreateTaskComment;
use App\Actions\TaskComment\Data\CreateTaskCommentData;
use App\Enums\PullRequestChecksState;
use App\Enums\PullRequestState;
use App\Jobs\SettleApprovedReviewJob;
use App\Models\AiRun;
use App\Models\Task;
use App\Models\TaskPullRequest;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Decides where a task goes after a code review approved its pull request, from the pull request's
 * checks on GitHub. Passed checks, or none, move it into the reviewer's done lane. Failed ones send
 * it back into the changes lane, with a comment naming them. While they run, kviqi looks again
 * every `CHECK_SECONDS`, for at most `MAX_MINUTES`, and then leaves the task for a person.
 */
class SettleApprovedReview
{
    public const int CHECK_SECONDS = 60;

    public const int MAX_MINUTES = 60;

    public function __construct(
        private readonly RefreshPullRequest $refreshPullRequest,
        private readonly MoveAgentRunTask $moveAgentRunTask,
        private readonly CreateTaskComment $createTaskComment,
    ) {}

    /**
     * Does nothing once someone has moved the task out of the lane it was approved in, or the
     * agent has started another review of it. Both can happen while GitHub answers, so they are
     * checked again with the task locked before anything changes.
     *
     * @param  int  $statusId  the task's status when it was approved
     */
    public function handle(AiRun $run, int $statusId, CarbonInterface $waitUntil): void
    {
        if ($this->taskToSettle($run, $statusId) === null) {
            return;
        }

        $pullRequest = $run->pullRequest();
        $checksState = $this->checksState($run, $pullRequest);

        if ($checksState === PullRequestChecksState::Pending && now()->lt($waitUntil)) {
            SettleApprovedReviewJob::dispatch($run->id, $statusId, $waitUntil)->delay(now()->addSeconds(self::CHECK_SECONDS));

            return;
        }

        DB::transaction(function () use ($run, $statusId, $pullRequest, $checksState): void {
            $task = $this->taskToSettle($run, $statusId, lock: true);

            if ($task === null) {
                return;
            }

            match ($checksState) {
                PullRequestChecksState::Failure => $this->failed($run, $task, $pullRequest),
                PullRequestChecksState::Pending => $this->comment($run, $task, 'I approved the pull request, but did not see its checks finish within '.self::MAX_MINUTES.' minutes, so I left the task here.'),
                default => $this->moveAgentRunTask->approved($run),
            };
        });
    }

    /**
     * The run's task, or null once it has left this status or a newer review of it has started.
     */
    private function taskToSettle(AiRun $run, int $statusId, bool $lock = false): ?Task
    {
        $task = Task::query()
            ->whereKey($run->task_id)
            ->where('status_id', $statusId)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();

        $hasNewerReview = AiRun::query()
            ->withoutGlobalScope('stack')
            ->where('task_id', $run->task_id)
            ->where('agent_id', $run->agent_id)
            ->where('id', '>', $run->id)
            ->exists();

        return $hasNewerReview ? null : $task;
    }

    /**
     * Read the checks from GitHub now, and say what they mean for moving the task. A pull request
     * kviqi has never been able to read counts as one without checks, and so does one that is
     * already merged or closed.
     */
    private function checksState(AiRun $run, ?TaskPullRequest $pullRequest): ?PullRequestChecksState
    {
        if ($pullRequest === null) {
            return null;
        }

        $checksState = $this->refreshPullRequest->handle($run->stack_id, $pullRequest->owner, $pullRequest->repo, $pullRequest->number);
        $pullRequest->refresh();

        if ($pullRequest->last_synced_at === null || in_array($pullRequest->state, [PullRequestState::Merged, PullRequestState::Closed], true)) {
            return null;
        }

        return $checksState;
    }

    /**
     * The comment comes first, so the agent the move starts finds it on the task.
     */
    private function failed(AiRun $run, Task $task, TaskPullRequest $pullRequest): void
    {
        $sendsBack = $this->moveAgentRunTask->canSendBack($run);
        $failedChecks = $this->describeFailedChecks($pullRequest);

        $this->comment($run, $task, ($sendsBack
            ? 'I approved the pull request, but its checks are failing, so I sent the task back. Fix them in the same pull request.'
            : 'I approved the pull request, but its checks are failing, so I left the task here for someone to look at.'
        ).($failedChecks === '' ? '' : "\n\n{$failedChecks}"));

        if ($sendsBack) {
            $this->moveAgentRunTask->sendBack($run);
        }
    }

    /**
     * A Markdown list of the failed checks, each linking to its log.
     */
    private function describeFailedChecks(TaskPullRequest $pullRequest): string
    {
        return collect($pullRequest->checks ?? [])
            ->where('state', PullRequestChecksState::Failure->value)
            ->map(function (array $check): string {
                $name = EscapeMarkdown::text($check['name']);

                return $check['url'] === null ? "- {$name}" : "- [{$name}](<{$check['url']}>)";
            })
            ->implode("\n");
    }

    private function comment(AiRun $run, Task $task, string $body): void
    {
        if ($run->agent?->user !== null) {
            $this->createTaskComment->create($run->agent->user, $task, CreateTaskCommentData::from(['body' => $body]));
        }
    }
}
