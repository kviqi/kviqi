<?php

namespace App\Actions\PullRequest;

use App\Actions\PullRequest\Helpers\ParsePullRequestUrl;
use App\Actions\PullRequest\Helpers\StoreTaskPullRequest;
use App\Actions\Realtime\BroadcastStackChange;
use App\Actions\Repository\Helpers\FindStackRepository;
use App\Models\AiAgent;
use App\Models\AiRun;
use App\Models\Task;
use App\Models\TaskPullRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AttachAgentPullRequest
{
    public function __construct(
        private readonly ParsePullRequestUrl $parsePullRequestUrl,
        private readonly FindStackRepository $findStackRepository,
        private readonly StoreTaskPullRequest $storeTaskPullRequest,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Attach the pull request a coding agent's run opened to the run's task, as the agent, and
     * keep its link on the run so the run's result can link it. It is ignored unless it belongs
     * to the run's repository. When the task already has it, it fills in who attached it if
     * that is missing.
     */
    public function handle(AiRun $run, string $url): void
    {
        $task = $run->task;

        if (! $task instanceof Task || $run->repository_id === null) {
            return;
        }

        try {
            $parsed = $this->parsePullRequestUrl->handle($url);
        } catch (ValidationException) {
            $this->ignore($run);

            return;
        }

        $repository = $this->findStackRepository->byName($run->stack_id, "{$parsed['owner']}/{$parsed['repo']}");

        if ($repository?->id !== $run->repository_id) {
            $this->ignore($run);

            return;
        }

        $agent = AiAgent::withTrashed()->with('user')->findOrFail($run->agent_id);
        $branch = $run->context_snapshot['branch'] ?? null;

        if (! $this->fillExisting($run, $task, $parsed, $agent->user_id)) {
            try {
                $this->storeTaskPullRequest->handle(
                    $run->stack_id,
                    $task,
                    $parsed,
                    $repository,
                    $agent->user,
                    runId: $run->id,
                    headBranch: is_string($branch) ? $branch : null,
                );
            } catch (UniqueConstraintViolationException) {
                $this->fillExisting($run, $task, $parsed, $agent->user_id);
            }
        }

        $run->update(['pull_request_url' => $parsed['url']]);
    }

    /**
     * When the task already has the pull request, fill in the run that first attached it and
     * the agent as attacher where they are missing, and say so.
     *
     * @param  array{owner: string, repo: string, number: int, url: string}  $parsed
     */
    private function fillExisting(AiRun $run, Task $task, array $parsed, int $agentUserId): bool
    {
        $existing = $task->pullRequests()
            ->forPullRequest($parsed['owner'], $parsed['repo'], $parsed['number'])
            ->first();

        if (! $existing instanceof TaskPullRequest) {
            return false;
        }

        $existing->run_id ??= $run->id;
        $existing->attached_by ??= $agentUserId;

        if ($existing->isDirty()) {
            $existing->save();
            $this->broadcastStackChange->forStackId($run->stack_id, 'task_pull_requests', $task->public_id);
        }

        return true;
    }

    private function ignore(AiRun $run): void
    {
        Log::warning('Ignored a pull request reported by an agent run that is not on its repository.', [
            'run' => $run->public_id,
        ]);
    }
}
