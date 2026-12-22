<?php

namespace App\Actions\PullRequest\Helpers;

use App\Models\Task;
use App\Models\TaskPullRequest;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class ResolveTaskPullRequest
{
    public function __construct(
        private readonly ParsePullRequestUrl $parsePullRequestUrl,
    ) {}

    /**
     * The task's pull request that `$reference` names, by its GitHub link, its number (`12` or
     * `#12`) or its id; or, without a reference, the task's only pull request.
     *
     * @throws ValidationException when it names none of the task's pull requests or several (the same
     *                             number in two repositories), or there is no reference and the
     *                             task has none or several
     */
    public function handle(Task $task, ?string $reference): TaskPullRequest
    {
        $reference = trim((string) $reference);

        if ($reference === '') {
            return $this->onlyPullRequest($task);
        }

        if (preg_match(ParsePullRequestUrl::PATTERN, $reference) === 1) {
            $parsed = $this->parsePullRequestUrl->handle($reference);
            $pullRequest = $task->pullRequests()->forPullRequest($parsed['owner'], $parsed['repo'], $parsed['number'])->first();
        } else {
            $number = ltrim($reference, '#');
            $matches = $task->pullRequests()
                ->where(fn ($query) => $query->where('public_id', $reference)
                    ->when(ctype_digit($number), fn ($query) => $query->orWhere('number', (int) $number)))
                ->orderBy('id')
                ->get();

            if ($matches->count() > 1) {
                $this->refuseSeveral($matches, " with number {$number}");
            }

            $pullRequest = $matches->first();
        }

        return $pullRequest ?? throw ValidationException::withMessages([
            'pull_request' => ["The task has no pull request {$reference}."],
        ]);
    }

    /**
     * @throws ValidationException
     */
    private function onlyPullRequest(Task $task): TaskPullRequest
    {
        $pullRequests = $task->pullRequests()->orderBy('id')->get();

        if ($pullRequests->count() === 1) {
            return $pullRequests->first();
        }

        if ($pullRequests->isEmpty()) {
            throw ValidationException::withMessages(['pull_request' => ['This task has no pull requests.']]);
        }

        $this->refuseSeveral($pullRequests);
    }

    /**
     * Ask which of these pull requests is meant, by what always tells them apart: two can have
     * the same number in different repositories.
     *
     * @param  Collection<int, TaskPullRequest>  $pullRequests
     *
     * @throws ValidationException
     */
    private function refuseSeveral(Collection $pullRequests, string $which = ''): never
    {
        $choices = $pullRequests->map(fn (TaskPullRequest $pullRequest): string => "{$pullRequest->url} ({$pullRequest->public_id})")->join(', ');

        throw ValidationException::withMessages([
            'pull_request' => ["This task has {$pullRequests->count()} pull requests{$which}. Say which with pull_request, by its URL or id: {$choices}."],
        ]);
    }
}
