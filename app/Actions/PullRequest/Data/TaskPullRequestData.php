<?php

namespace App\Actions\PullRequest\Data;

use App\Enums\PullRequestChecksState;
use App\Enums\PullRequestReviewDecision;
use App\Enums\PullRequestState;
use App\Models\TaskPullRequest;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A pull request on a task. When `status_available` is false (no GitHub token, or GitHub has
 * not answered yet), state, review decision and checks are null or empty and only the link can be shown.
 * `greptile_review` is null unless the stack has a Greptile key and Greptile has been asked;
 * `greptile_available` says whether the stack has a key, so a review can be requested.
 */
#[TypeScript]
class TaskPullRequestData extends Data
{
    /**
     * @param  list<TaskPullRequestCheckData>  $checks
     */
    public function __construct(
        public readonly string $public_id,
        public readonly string $url,
        public readonly string $owner,
        public readonly string $repo,
        public readonly int $number,
        public readonly ?string $title,
        public readonly bool $status_available,
        public readonly ?PullRequestState $state,
        public readonly ?PullRequestReviewDecision $review_decision,
        public readonly ?PullRequestChecksState $checks_state,
        public readonly array $checks,
        public readonly ?string $head_branch,
        public readonly ?string $author_login,
        public readonly ?string $repository_public_id,
        public readonly ?string $attached_by_name,
        public readonly ?string $last_synced_at,
        public readonly string $created_at,
        public readonly ?TaskPullRequestGreptileReviewData $greptile_review,
        public readonly bool $greptile_available,
    ) {}

    /**
     * Expects `repository` and `attacher` to be loaded; they are loaded when missing.
     *
     * @param  int|null  $greptileMinimumScore  from `GreptileMinimumScore`, or null when the stack has no Greptile key
     */
    public static function fromModel(TaskPullRequest $pullRequest, bool $hasToken, ?int $greptileMinimumScore): self
    {
        $pullRequest->loadMissing(['repository', 'attacher']);

        $statusAvailable = $hasToken && $pullRequest->last_synced_at !== null;

        return new self(
            public_id: $pullRequest->public_id,
            url: $pullRequest->url,
            owner: $pullRequest->owner,
            repo: $pullRequest->repo,
            number: $pullRequest->number,
            title: $pullRequest->title,
            status_available: $statusAvailable,
            state: $statusAvailable ? $pullRequest->state : null,
            review_decision: $statusAvailable ? $pullRequest->review_decision : null,
            checks_state: $statusAvailable ? $pullRequest->checks_state : null,
            checks: $statusAvailable ? array_map(TaskPullRequestCheckData::from(...), $pullRequest->checks ?? []) : [],
            head_branch: $pullRequest->head_branch,
            author_login: $pullRequest->author_login,
            repository_public_id: $pullRequest->repository?->public_id,
            attached_by_name: $pullRequest->attacher?->name,
            last_synced_at: $pullRequest->last_synced_at?->toIso8601String(),
            created_at: $pullRequest->created_at->toIso8601String(),
            greptile_review: $greptileMinimumScore === null ? null : TaskPullRequestGreptileReviewData::fromModel($pullRequest, $greptileMinimumScore),
            greptile_available: $greptileMinimumScore !== null,
        );
    }
}
