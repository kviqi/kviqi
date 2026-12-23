<?php

namespace App\Actions\PullRequest\Helpers;

use App\Actions\GitHub\Helpers\GitHubClient;

/**
 * Reads the checks on a commit from GitHub. GitHub doesn't show check runs of a private repository
 * to a fine-grained token, the kind kviqi asks for, so without them the commit's GitHub Actions
 * jobs are read instead. Its workflow runs are asked for along with the rest to save a round.
 */
class FetchCommitChecks
{
    private const int MAX_WORKFLOW_RUNS = 20;

    public function __construct(private readonly GitHubClient $gitHubClient) {}

    /**
     * The commit's check runs and its combined legacy status, each null when it could not be read.
     * `is_complete` says whether both could, with every check in them.
     *
     * @param  string  $repositoryPath  such as `/repos/acme/web`
     * @return array{check_runs: array<array-key, mixed>|null, status: array<array-key, mixed>|null, is_complete: bool}
     */
    public function handle(string $token, string $repositoryPath, string $sha): array
    {
        $commit = "{$repositoryPath}/commits/".rawurlencode($sha);

        $checks = $this->gitHubClient->getMany($token, [
            'check_runs' => ['path' => "{$commit}/check-runs", 'query' => ['per_page' => 100]],
            'status' => ['path' => "{$commit}/status"],
            'workflow_runs' => ['path' => "{$repositoryPath}/actions/runs", 'query' => ['head_sha' => $sha, 'per_page' => self::MAX_WORKFLOW_RUNS]],
        ]);

        $checkRuns = $checks['check_runs'] ?? $this->actionsJobs($token, $repositoryPath, $checks['workflow_runs']);

        return [
            'check_runs' => $checkRuns,
            'status' => $checks['status'],
            'is_complete' => $checkRuns !== null && $checks['status'] !== null && ! $this->isCutOff($checkRuns, 'check_runs'),
        ];
    }

    /**
     * The commit's GitHub Actions jobs in the shape of a check runs response, which names a job's
     * fields the same. A workflow run that hasn't finished is listed beside its jobs, since more of
     * them may follow, and so is one whose jobs can't be read or that has none.
     *
     * @param  array<array-key, mixed>|null  $runs  a `GET .../actions/runs` response
     * @return array{check_runs: list<mixed>, total_count?: int}|null
     */
    private function actionsJobs(string $token, string $repositoryPath, ?array $runs): ?array
    {
        if (! is_array($runs['workflow_runs'] ?? null)) {
            return null;
        }

        $workflowRuns = collect($runs['workflow_runs'])
            ->filter(fn (mixed $run): bool => is_array($run) && is_int($run['id'] ?? null))
            ->keyBy(fn (array $run): string => "run-{$run['id']}");

        if ($workflowRuns->isEmpty()) {
            return ['check_runs' => []];
        }

        $jobs = $this->gitHubClient->getMany($token, $workflowRuns
            ->map(fn (array $run): array => [
                'path' => "{$repositoryPath}/actions/runs/{$run['id']}/jobs",
                'query' => ['filter' => 'latest', 'per_page' => 100],
            ])
            ->all());

        $isCutOff = $this->isCutOff($runs, 'workflow_runs')
            || collect($jobs)->contains(fn (?array $response): bool => $response !== null && $this->isCutOff($response, 'jobs'));

        $checkRuns = array_values($workflowRuns
            ->flatMap(function (array $run, string $key) use ($jobs): array {
                $runJobs = is_array($jobs[$key]['jobs'] ?? null) ? array_values($jobs[$key]['jobs']) : [];

                return $runJobs === [] || ($run['status'] ?? null) !== 'completed' ? [...$runJobs, $run] : $runJobs;
            })
            ->all());

        return ['check_runs' => $checkRuns, 'total_count' => count($checkRuns) + ($isCutOff ? 1 : 0)];
    }

    /**
     * Whether GitHub has more items than the one page of them kviqi reads.
     *
     * @param  array<array-key, mixed>  $response
     */
    private function isCutOff(array $response, string $key): bool
    {
        return (int) ($response['total_count'] ?? 0) > count(is_array($response[$key] ?? null) ? $response[$key] : []);
    }
}
