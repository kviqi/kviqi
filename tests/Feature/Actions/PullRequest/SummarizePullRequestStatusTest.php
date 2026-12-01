<?php

use App\Actions\PullRequest\Helpers\SummarizePullRequestStatus;
use App\Enums\PullRequestChecksState;

/**
 * @param  list<array<string, string|null>>  $runs
 * @return array<string, mixed>
 */
function checkRunsResponse(array $runs): array
{
    return ['total_count' => count($runs), 'check_runs' => $runs];
}

/**
 * @return array<string, mixed>
 */
function combinedStatusResponse(string $state, int $totalCount = 1): array
{
    return ['state' => $state, 'total_count' => $totalCount, 'statuses' => []];
}

describe('SummarizePullRequestStatus checks state', function (): void {
    it('combines check runs with the commit status', function (?array $checkRuns, ?array $combinedStatus, ?PullRequestChecksState $expected): void {
        expect(app(SummarizePullRequestStatus::class)->checksState($checkRuns, $combinedStatus))->toBe($expected);
    })->with([
        'a failed status beats passing runs' => [
            checkRunsResponse([['status' => 'completed', 'conclusion' => 'success']]), combinedStatusResponse('failure'), PullRequestChecksState::Failure,
        ],
        'an errored status is a failure' => [
            checkRunsResponse([]), combinedStatusResponse('error'), PullRequestChecksState::Failure,
        ],
        'a failed run beats a pending status' => [
            checkRunsResponse([['status' => 'completed', 'conclusion' => 'failure']]), combinedStatusResponse('pending'), PullRequestChecksState::Failure,
        ],
        'a pending status beats passing runs' => [
            checkRunsResponse([['status' => 'completed', 'conclusion' => 'success']]), combinedStatusResponse('pending'), PullRequestChecksState::Pending,
        ],
        'an unfinished run beats a passing status' => [
            checkRunsResponse([['status' => 'in_progress', 'conclusion' => null]]), combinedStatusResponse('success'), PullRequestChecksState::Pending,
        ],
        'both passing' => [
            checkRunsResponse([['status' => 'completed', 'conclusion' => 'success']]), combinedStatusResponse('success'), PullRequestChecksState::Success,
        ],
        'a status without statuses is ignored' => [
            checkRunsResponse([['status' => 'completed', 'conclusion' => 'success']]), combinedStatusResponse('pending', 0), PullRequestChecksState::Success,
        ],
        'only a passing status' => [
            checkRunsResponse([]), combinedStatusResponse('success'), PullRequestChecksState::Success,
        ],
        'nothing reported' => [
            checkRunsResponse([]), combinedStatusResponse('pending', 0), PullRequestChecksState::None,
        ],
        'only the status could be read' => [
            null, combinedStatusResponse('failure'), PullRequestChecksState::Failure,
        ],
        'only the check runs could be read' => [
            checkRunsResponse([['status' => 'queued', 'conclusion' => null]]), null, PullRequestChecksState::Pending,
        ],
        'neither could be read' => [
            null, null, null,
        ],
    ]);
});
