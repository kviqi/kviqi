<?php

namespace App\Http\Controllers\Web;

use App\Actions\Greptile\RequestGreptileReview;
use App\Actions\PullRequest\AttachPullRequest;
use App\Actions\PullRequest\Data\AttachPullRequestData;
use App\Actions\PullRequest\Data\TaskPullRequestData;
use App\Actions\PullRequest\DetachPullRequest;
use App\Actions\PullRequest\ListTaskPullRequests;
use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskPullRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class TaskPullRequestController extends Controller
{
    public function __construct(
        private readonly ListTaskPullRequests $listTaskPullRequests,
        private readonly AttachPullRequest $attachPullRequest,
        private readonly DetachPullRequest $detachPullRequest,
        private readonly RequestGreptileReview $requestGreptileReview,
    ) {}

    /**
     * List the task's pull requests, refreshing stale status from GitHub.
     *
     * @return Collection<int, TaskPullRequestData>
     */
    public function index(Task $task): Collection
    {
        Gate::authorize('view', $task);

        return $this->listTaskPullRequests->handle($task);
    }

    /** Attach a pull request to the task by its URL. */
    public function store(AttachPullRequestData $data, Task $task, Request $request): TaskPullRequestData
    {
        Gate::authorize('update', $task);

        return $this->attachPullRequest->handle($request->user(), $task, $data);
    }

    /** Remove a pull request from the task. */
    public function destroy(Task $task, TaskPullRequest $pullRequest): Response
    {
        Gate::authorize('update', $task);

        $this->detachPullRequest->handle($task, $pullRequest);

        return response()->noContent();
    }

    /** Ask Greptile to review the pull request again and post its review on it. */
    public function requestGreptileReview(Task $task, TaskPullRequest $pullRequest): TaskPullRequestData
    {
        Gate::authorize('update', $task);

        return $this->requestGreptileReview->handle($task, $pullRequest);
    }
}
