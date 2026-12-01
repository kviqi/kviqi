<?php

namespace App\Actions\PullRequest;

use App\Actions\PullRequest\Data\AttachPullRequestData;
use App\Actions\PullRequest\Data\TaskPullRequestData;
use App\Actions\PullRequest\Helpers\ParsePullRequestUrl;
use App\Actions\PullRequest\Helpers\ResolveTaskStackId;
use App\Actions\PullRequest\Helpers\StoreTaskPullRequest;
use App\Actions\Repository\Helpers\FindStackRepository;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class AttachPullRequest
{
    public function __construct(
        private readonly ParsePullRequestUrl $parsePullRequestUrl,
        private readonly ResolveTaskStackId $resolveTaskStackId,
        private readonly FindStackRepository $findStackRepository,
        private readonly StoreTaskPullRequest $storeTaskPullRequest,
    ) {}

    /**
     * Attach a GitHub pull request to a task by its URL, and queue a read of its status when the
     * stack has a GitHub token. It is linked to the stack's repository of the same name, if any.
     *
     * @throws ValidationException when the URL is not a pull request, or it is already on the task
     */
    public function handle(User $actor, Task $task, AttachPullRequestData $data): TaskPullRequestData
    {
        $parsed = $this->parsePullRequestUrl->handle($data->url);
        $stackId = $this->resolveTaskStackId->handle($task);

        if ($task->pullRequests()->forPullRequest($parsed['owner'], $parsed['repo'], $parsed['number'])->exists()) {
            throw $this->alreadyAttached();
        }

        $repository = $this->findStackRepository->byName($stackId, "{$parsed['owner']}/{$parsed['repo']}");

        try {
            return $this->storeTaskPullRequest->handle($stackId, $task, $parsed, $repository, $actor);
        } catch (UniqueConstraintViolationException) {
            throw $this->alreadyAttached();
        }
    }

    private function alreadyAttached(): ValidationException
    {
        return ValidationException::withMessages([
            'url' => ['This pull request is already on the task.'],
        ]);
    }
}
