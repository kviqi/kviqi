<?php

namespace App\Actions\PullRequest\Helpers;

use App\Enums\PullRequestChecksState;
use App\Enums\PullRequestReviewDecision;
use App\Enums\PullRequestState;

/**
 * Turns GitHub REST responses into the states a task shows.
 */
class SummarizePullRequestStatus
{
    /** Check run conclusions that count as a failed check. */
    private const array FAILED_CONCLUSIONS = ['failure', 'timed_out', 'cancelled', 'action_required', 'startup_failure'];

    /**
     * @param  array<array-key, mixed>  $pull  a `GET /repos/{owner}/{repo}/pulls/{number}` response
     */
    public function state(array $pull): PullRequestState
    {
        return match (true) {
            (bool) ($pull['merged'] ?? false) || filled($pull['merged_at'] ?? null) => PullRequestState::Merged,
            ($pull['state'] ?? 'open') === 'closed' => PullRequestState::Closed,
            (bool) ($pull['draft'] ?? false) => PullRequestState::Draft,
            default => PullRequestState::Open,
        };
    }

    /**
     * The latest approving or blocking review from each reviewer decides. A dismissed review
     * no longer counts. Without either, a pending review request means review is required.
     *
     * @param  array<array-key, mixed>  $pull
     * @param  array<array-key, mixed>  $reviews  a `GET .../pulls/{number}/reviews` response
     */
    public function reviewDecision(array $pull, array $reviews): PullRequestReviewDecision
    {
        $latestByReviewer = [];

        foreach ($reviews as $review) {
            if (! is_array($review)) {
                continue;
            }

            $reviewer = $review['user']['login'] ?? null;
            $state = $review['state'] ?? null;

            if (! is_string($reviewer) || ! in_array($state, ['APPROVED', 'CHANGES_REQUESTED', 'DISMISSED'], true)) {
                continue;
            }

            $latestByReviewer[$reviewer] = $state;
        }

        if (in_array('CHANGES_REQUESTED', $latestByReviewer, true)) {
            return PullRequestReviewDecision::ChangesRequested;
        }

        if (in_array('APPROVED', $latestByReviewer, true)) {
            return PullRequestReviewDecision::Approved;
        }

        if (filled($pull['requested_reviewers'] ?? []) || filled($pull['requested_teams'] ?? [])) {
            return PullRequestReviewDecision::ReviewRequired;
        }

        return PullRequestReviewDecision::None;
    }

    /**
     * Combine check runs and legacy commit statuses: any failure fails, otherwise anything
     * unfinished is pending. Null when neither could be read.
     *
     * @param  array<array-key, mixed>|null  $checkRuns  a `GET .../commits/{sha}/check-runs` response
     * @param  array<array-key, mixed>|null  $combinedStatus  a `GET .../commits/{sha}/status` response
     */
    public function checksState(?array $checkRuns, ?array $combinedStatus): ?PullRequestChecksState
    {
        if ($checkRuns === null && $combinedStatus === null) {
            return null;
        }

        $states = collect([
            $checkRuns === null ? null : $this->checkRunsState($checkRuns),
            $combinedStatus === null ? null : $this->combinedStatusState($combinedStatus),
        ])->filter();

        foreach ([PullRequestChecksState::Failure, PullRequestChecksState::Pending, PullRequestChecksState::Success] as $state) {
            if ($states->contains($state)) {
                return $state;
            }
        }

        return PullRequestChecksState::None;
    }

    /**
     * @param  array<array-key, mixed>  $checkRuns
     */
    private function checkRunsState(array $checkRuns): PullRequestChecksState
    {
        $runs = collect(is_array($checkRuns['check_runs'] ?? null) ? $checkRuns['check_runs'] : [])
            ->filter(fn (mixed $run): bool => is_array($run));

        if ($runs->isEmpty()) {
            return PullRequestChecksState::None;
        }

        if ($runs->contains(fn (array $run): bool => in_array($run['conclusion'] ?? null, self::FAILED_CONCLUSIONS, true))) {
            return PullRequestChecksState::Failure;
        }

        if ($runs->contains(fn (array $run): bool => ($run['status'] ?? null) !== 'completed')) {
            return PullRequestChecksState::Pending;
        }

        return PullRequestChecksState::Success;
    }

    /**
     * @param  array<array-key, mixed>  $combinedStatus
     */
    private function combinedStatusState(array $combinedStatus): PullRequestChecksState
    {
        if ((int) ($combinedStatus['total_count'] ?? 0) === 0) {
            return PullRequestChecksState::None;
        }

        return match ($combinedStatus['state'] ?? null) {
            'failure', 'error' => PullRequestChecksState::Failure,
            'success' => PullRequestChecksState::Success,
            default => PullRequestChecksState::Pending,
        };
    }
}
