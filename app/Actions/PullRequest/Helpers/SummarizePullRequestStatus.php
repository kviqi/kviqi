<?php

namespace App\Actions\PullRequest\Helpers;

use App\Enums\PullRequestChecksState;
use App\Enums\PullRequestReviewDecision;
use App\Enums\PullRequestState;
use Illuminate\Support\Collection;

/**
 * Turns GitHub REST responses into the states a task shows.
 */
class SummarizePullRequestStatus
{
    /** Check run conclusions that count as a failed check. */
    private const array FAILED_CONCLUSIONS = ['failure', 'timed_out', 'cancelled', 'action_required', 'startup_failure'];

    /** The state that counts most comes first. */
    private const array WORST_FIRST = [PullRequestChecksState::Failure, PullRequestChecksState::Pending, PullRequestChecksState::Success, PullRequestChecksState::None];

    /** A commit rarely has more checks than this, and a task shows no more. */
    private const int MAX_CHECKS = 50;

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

        return collect(self::WORST_FIRST)->first(fn (PullRequestChecksState $state): bool => $states->contains($state));
    }

    /**
     * Every check by name with its state and link, failing ones first, then running, passed and
     * skipped ones.
     *
     * @param  array<array-key, mixed>|null  $checkRuns  a `GET .../commits/{sha}/check-runs` response
     * @param  array<array-key, mixed>|null  $combinedStatus  a `GET .../commits/{sha}/status` response
     * @return list<array{name: string, state: string, url: string|null}>
     */
    public function checks(?array $checkRuns, ?array $combinedStatus): array
    {
        $runs = $this->listOf($checkRuns, 'check_runs')
            ->map(fn (array $run): array => $this->check($run['name'] ?? null, $this->checkRunState($run), $run['html_url'] ?? null));

        $statuses = $this->listOf($combinedStatus, 'statuses')
            ->map(fn (array $status): array => $this->check($status['context'] ?? null, $this->statusState($status['state'] ?? null), $status['target_url'] ?? null));

        return array_values($runs->concat($statuses)
            ->sortBy(fn (array $check): int => (int) array_search(PullRequestChecksState::from($check['state']), self::WORST_FIRST, true))
            ->take(self::MAX_CHECKS)
            ->all());
    }

    /**
     * The link comes from whoever reported the check, so only a web address is kept.
     *
     * @return array{name: string, state: string, url: string|null}
     */
    private function check(mixed $name, PullRequestChecksState $state, mixed $url): array
    {
        return [
            'name' => is_string($name) && trim($name) !== '' ? mb_substr(trim($name), 0, 200) : 'Unnamed check',
            'state' => $state->value,
            'url' => is_string($url) && preg_match('#^https?://#i', $url) === 1 ? $url : null,
        ];
    }

    /**
     * @param  array<array-key, mixed>|null  $response
     * @return Collection<int, array<array-key, mixed>>
     */
    private function listOf(?array $response, string $key): Collection
    {
        return collect(is_array($response[$key] ?? null) ? $response[$key] : [])
            ->filter(fn (mixed $item): bool => is_array($item))
            ->values();
    }

    /**
     * @param  array<array-key, mixed>  $checkRuns
     */
    private function checkRunsState(array $checkRuns): PullRequestChecksState
    {
        $states = $this->listOf($checkRuns, 'check_runs')->map($this->checkRunState(...));

        return match (true) {
            $states->isEmpty() => PullRequestChecksState::None,
            $states->contains(PullRequestChecksState::Failure) => PullRequestChecksState::Failure,
            $states->contains(PullRequestChecksState::Pending) => PullRequestChecksState::Pending,
            default => PullRequestChecksState::Success,
        };
    }

    /**
     * @param  array<array-key, mixed>  $run
     */
    private function checkRunState(array $run): PullRequestChecksState
    {
        $conclusion = $run['conclusion'] ?? null;

        return match (true) {
            in_array($conclusion, self::FAILED_CONCLUSIONS, true) => PullRequestChecksState::Failure,
            ($run['status'] ?? null) !== 'completed' => PullRequestChecksState::Pending,
            in_array($conclusion, ['skipped', 'neutral'], true) => PullRequestChecksState::None,
            default => PullRequestChecksState::Success,
        };
    }

    /**
     * @param  array<array-key, mixed>  $combinedStatus
     */
    private function combinedStatusState(array $combinedStatus): PullRequestChecksState
    {
        if ((int) ($combinedStatus['total_count'] ?? 0) === 0) {
            return PullRequestChecksState::None;
        }

        return $this->statusState($combinedStatus['state'] ?? null);
    }

    private function statusState(mixed $state): PullRequestChecksState
    {
        return match ($state) {
            'failure', 'error' => PullRequestChecksState::Failure,
            'success' => PullRequestChecksState::Success,
            default => PullRequestChecksState::Pending,
        };
    }
}
