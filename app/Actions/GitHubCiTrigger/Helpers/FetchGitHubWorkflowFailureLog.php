<?php

namespace App\Actions\GitHubCiTrigger\Helpers;

use App\Actions\GitHub\Helpers\GitHubClient;
use App\Actions\GitHub\Helpers\StackGitHubToken;
use App\Models\AiRepository;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Fetches failing job summaries and the tail of the first failing job's log from GitHub Actions.
 * Never throws: any network, auth, or redirect issue returns empty/partial data so the bug task
 * is still created with the workflow run URL and commit metadata.
 */
class FetchGitHubWorkflowFailureLog
{
    public const int MAX_FAILED_JOBS = 3;

    public const int JOBS_PER_PAGE = 100;

    public const int MAX_JOB_PAGES = 5;

    public const int MAX_LOG_LINES = 120;

    public const int MAX_LOG_CHARACTERS = 10000;

    /**
     * Rolling tail buffer held in memory while streaming a job log.
     */
    public const int MAX_TAIL_BUFFER_BYTES = 128 * 1024;

    /**
     * Hard upper bound on bytes read from a single job log stream.
     */
    public const int MAX_STREAM_READ_BYTES = 20 * 1024 * 1024;

    private const int STREAM_CHUNK_BYTES = 16 * 1024;

    /**
     * Hosts GitHub's job log endpoint is allowed to redirect to without leaking credentials.
     *
     * @var list<string>
     */
    private const array ALLOWED_LOG_HOST_SUFFIXES = [
        '.githubusercontent.com',
        '.blob.core.windows.net',
        '.github.com',
    ];

    public function __construct(
        private readonly GitHubClient $gitHubClient,
        private readonly StackGitHubToken $stackGitHubToken,
    ) {}

    /**
     * @return array{failed_jobs: list<array{name: string, html_url: string|null, failed_steps: list<string>}>, log_job_name: string|null, log_excerpt: string|null}
     */
    public function handle(AiRepository $repository, int $workflowRunId): array
    {
        $parts = explode('/', $repository->name, 2);

        if (count($parts) !== 2) {
            return ['failed_jobs' => [], 'log_job_name' => null, 'log_excerpt' => null];
        }

        [$owner, $repo] = $parts;
        $token = $this->stackGitHubToken->forStack((int) $repository->stack_id);

        $failedJobs = [];
        $firstFailedJobId = null;
        $firstFailedJobName = null;

        for ($page = 1; $page <= self::MAX_JOB_PAGES; $page++) {
            $jobsPayload = $this->gitHubClient->get(
                $token,
                "/repos/{$owner}/{$repo}/actions/runs/{$workflowRunId}/jobs",
                ['filter' => 'latest', 'per_page' => self::JOBS_PER_PAGE, 'page' => $page],
            );

            $jobs = is_array($jobsPayload['jobs'] ?? null) ? $jobsPayload['jobs'] : [];

            foreach ($jobs as $job) {
                if (! is_array($job) || ($job['conclusion'] ?? null) !== 'failure') {
                    continue;
                }

                $jobName = is_string($job['name'] ?? null) && trim($job['name']) !== ''
                    ? trim($job['name'])
                    : 'Failed job';

                if ($firstFailedJobId === null && is_int($job['id'] ?? null) && $job['id'] > 0) {
                    $firstFailedJobId = $job['id'];
                    $firstFailedJobName = $jobName;
                }

                if (count($failedJobs) >= self::MAX_FAILED_JOBS) {
                    break 2;
                }

                $failedJobs[] = [
                    'name' => $jobName,
                    'html_url' => is_string($job['html_url'] ?? null) ? trim($job['html_url']) : null,
                    'failed_steps' => $this->extractFailedSteps($job),
                ];

                if (count($failedJobs) >= self::MAX_FAILED_JOBS) {
                    break 2;
                }
            }

            if (count($jobs) < self::JOBS_PER_PAGE) {
                break;
            }
        }

        $logExcerpt = $firstFailedJobId === null
            ? null
            : $this->fetchJobLogTail($token, $owner, $repo, $firstFailedJobId);

        return [
            'failed_jobs' => $failedJobs,
            'log_job_name' => $logExcerpt !== null ? $firstFailedJobName : null,
            'log_excerpt' => $logExcerpt,
        ];
    }

    /**
     * @param  array<array-key, mixed>  $job
     * @return list<string>
     */
    private function extractFailedSteps(array $job): array
    {
        $failedSteps = [];

        if (! is_array($job['steps'] ?? null)) {
            return $failedSteps;
        }

        foreach ($job['steps'] as $step) {
            if (is_array($step) && ($step['conclusion'] ?? null) === 'failure' && is_string($step['name'] ?? null)) {
                $stepName = trim($step['name']);

                if ($stepName !== '') {
                    $failedSteps[] = $stepName;
                }
            }
        }

        return $failedSteps;
    }

    private function fetchJobLogTail(?string $token, string $owner, string $repo, int $jobId): ?string
    {
        try {
            $response = Http::createPendingRequest()
                ->baseUrl(GitHubClient::API_URL)
                ->when($token, fn ($request, string $authToken) => $request->withToken($authToken))
                ->accept('application/vnd.github+json')
                ->withHeaders(['X-GitHub-Api-Version' => '2022-11-28'])
                ->withoutRedirecting()
                ->withOptions(['stream' => true])
                ->connectTimeout(GitHubClient::CONNECT_TIMEOUT_SECONDS)
                ->timeout(GitHubClient::TIMEOUT_SECONDS)
                ->get("/repos/{$owner}/{$repo}/actions/jobs/{$jobId}/logs");
        } catch (Throwable) {
            return null;
        }

        $rawLog = null;

        if ($response->successful()) {
            $rawLog = $this->readStreamTail($response);
        } elseif (in_array($response->status(), [301, 302, 303, 307, 308], true)) {
            $location = $response->header('Location');

            if ($this->isAllowedLogRedirect($location)) {
                $rawLog = $this->downloadRedirectedLog($location);
            }
        }

        if (! is_string($rawLog) || trim($rawLog) === '') {
            return null;
        }

        return $this->sanitizeTail($rawLog);
    }

    private function downloadRedirectedLog(string $url): ?string
    {
        try {
            $response = Http::createPendingRequest()
                ->withoutRedirecting()
                ->withHeaders(['Range' => 'bytes=-'.self::MAX_TAIL_BUFFER_BYTES])
                ->withOptions(['stream' => true])
                ->connectTimeout(GitHubClient::CONNECT_TIMEOUT_SECONDS)
                ->timeout(GitHubClient::TIMEOUT_SECONDS)
                ->get($url);
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        return $this->readStreamTail($response);
    }

    /**
     * Stream a response body in chunks, retaining only the last `MAX_TAIL_BUFFER_BYTES` in memory.
     * Returns null if a stream error occurs or if the response exceeds `MAX_STREAM_READ_BYTES`
     * before reaching EOF (avoiding returning an unrelated prefix as if it were the failing tail).
     */
    private function readStreamTail(Response $response): ?string
    {
        $stream = $response->toPsrResponse()->getBody();
        $tail = '';
        $totalRead = 0;

        try {
            while (! $stream->eof() && $totalRead < self::MAX_STREAM_READ_BYTES) {
                $chunk = $stream->read(self::STREAM_CHUNK_BYTES);

                if ($chunk === '') {
                    break;
                }

                $totalRead += strlen($chunk);
                $tail .= $chunk;

                if (strlen($tail) > self::MAX_TAIL_BUFFER_BYTES) {
                    $tail = substr($tail, -self::MAX_TAIL_BUFFER_BYTES);
                }
            }

            if (! $stream->eof()) {
                return null;
            }
        } catch (Throwable) {
            return null;
        } finally {
            try {
                $stream->close();
            } catch (Throwable) {
            }
        }

        return $tail;
    }

    private function isAllowedLogRedirect(string $location): bool
    {
        $parsed = parse_url($location);

        if (! is_array($parsed) || ($parsed['scheme'] ?? null) !== 'https') {
            return false;
        }

        $host = strtolower((string) ($parsed['host'] ?? ''));

        if ($host === '' || $host === 'github.com') {
            return $host === 'github.com';
        }

        foreach (self::ALLOWED_LOG_HOST_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }

        return false;
    }

    private function sanitizeTail(string $rawLog): ?string
    {
        $cleaned = preg_replace('/\x1B\[[0-9;?]*[A-Za-z]/', '', str_replace("\r", '', $rawLog));

        if (! is_string($cleaned)) {
            return null;
        }

        $lines = explode("\n", trim($cleaned));

        if (count($lines) > self::MAX_LOG_LINES) {
            $lines = array_slice($lines, -self::MAX_LOG_LINES);
        }

        $tail = trim(implode("\n", $lines));

        if ($tail === '') {
            return null;
        }

        if (mb_strlen($tail) > self::MAX_LOG_CHARACTERS) {
            $tail = mb_substr($tail, -self::MAX_LOG_CHARACTERS);
        }

        return $tail;
    }
}
