<?php

namespace App\Actions\PullRequest\Helpers;

use App\Actions\GitHub\Helpers\StackGitHubToken;
use App\Actions\Greptile\Helpers\GreptileMinimumScore;
use App\Actions\Greptile\Helpers\StackGreptileKey;
use App\Actions\PullRequest\Data\TaskPullRequestData;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\AiRepository;
use App\Models\Task;
use App\Models\TaskPullRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Puts a pull request on a task, for a person or an agent. Callers check who may attach it.
 */
class StoreTaskPullRequest
{
    public function __construct(
        private readonly StackGitHubToken $stackGitHubToken,
        private readonly StackGreptileKey $stackGreptileKey,
        private readonly GreptileMinimumScore $greptileMinimumScore,
        private readonly QueuePullRequestRefresh $queuePullRequestRefresh,
        private readonly GenerateTaskPullRequestPublicId $generateTaskPullRequestPublicId,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Store the pull request, queue a read of its status when the stack has a GitHub token or a
     * Greptile key, and tell the task's viewers.
     *
     * @param  array{owner: string, repo: string, number: int, url: string}  $parsed  from ParsePullRequestUrl
     * @param  int|null  $runId  the agent run that opened it
     * @param  string|null  $headBranch  the branch it was opened from, when known before GitHub is read
     *
     * @throws UniqueConstraintViolationException when the pull request is already on the task
     */
    public function handle(
        int $stackId,
        Task $task,
        array $parsed,
        ?AiRepository $repository,
        User $attacher,
        ?int $runId = null,
        ?string $headBranch = null,
    ): TaskPullRequestData {
        $pullRequest = TaskPullRequest::create([
            'public_id' => $this->generateTaskPullRequestPublicId->handle(),
            'task_id' => $task->id,
            'repository_id' => $repository?->id,
            'url' => $parsed['url'],
            'owner' => $parsed['owner'],
            'repo' => $parsed['repo'],
            'number' => $parsed['number'],
            'head_branch' => $headBranch,
            'attached_by' => $attacher->id,
            'run_id' => $runId,
        ]);

        $pullRequest->setRelation('repository', $repository);
        $pullRequest->setRelation('attacher', $attacher);

        $hasToken = $this->stackGitHubToken->forStack($stackId) !== null;
        $hasGreptileKey = $this->stackGreptileKey->forStack($stackId) !== null;

        if ($hasToken || $hasGreptileKey) {
            $this->queuePullRequestRefresh->now($stackId, $pullRequest);
        }

        $this->broadcastStackChange->forStackId($stackId, 'task_pull_requests', $task->public_id);

        return TaskPullRequestData::fromModel($pullRequest, $hasToken, $hasGreptileKey ? $this->greptileMinimumScore->forStack($stackId) : null);
    }
}
