<?php

namespace App\Actions\PullRequest\Helpers;

use App\Actions\Repository\Helpers\FindStackRepository;
use App\Models\Task;
use App\Models\TaskPullRequest;
use Illuminate\Database\Eloquent\Relations\Relation;

class ResolveReviewPullRequest
{
    public function __construct(
        private readonly FindStackRepository $findStackRepository,
    ) {}

    /**
     * The pull request a code review agent reviews on a task: the latest one attached that is
     * on one of the stack's repositories and not closed or merged. Its repository is loaded.
     */
    public function handle(Task $task, int $stackId): ?TaskPullRequest
    {
        return $task->pullRequests()
            ->reviewable()
            ->whereIn('repository_id', $this->findStackRepository->forStack($stackId)->select('id'))
            ->with(['repository' => fn (Relation $repository): Relation => $repository->withoutGlobalScope('stack')])
            ->orderByDesc('id')
            ->first();
    }
}
