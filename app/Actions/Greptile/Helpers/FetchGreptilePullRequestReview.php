<?php

namespace App\Actions\Greptile\Helpers;

use App\Enums\GreptileReviewStatus;
use App\Enums\GreptileRiskLevel;

class FetchGreptilePullRequestReview
{
    /** Findings of these severities count as blocking. */
    public const array BLOCKING_SEVERITIES = ['P0', 'P1'];

    public function __construct(
        private readonly GreptileClient $greptileClient,
    ) {}

    /**
     * Ask Greptile for its newest review of a GitHub pull request and return the `greptile_*`
     * columns of `task_pull_requests` for it. When Greptile has no review of the pull request,
     * every column is null. Returns null when Greptile does not answer, so the stored review stays.
     *
     * @return array<string, mixed>|null
     */
    public function handle(string $apiKey, string $owner, string $repo, int $number): ?array
    {
        $page = $this->greptileClient->get($apiKey, '/v1/code-reviews', [
            'remoteUrl' => GreptileClient::remoteUrl($owner, $repo),
            'mergeRequestKey' => (string) $number,
            'pageSize' => 1,
        ]);

        if ($page === null || ! is_array($page['items'] ?? null)) {
            return null;
        }

        $review = $page['items'][0] ?? null;

        if (! is_array($review)) {
            return $this->columns();
        }

        return $this->columnsForReview($review);
    }

    /**
     * The `greptile_*` columns of `task_pull_requests` for one of Greptile's Review objects, as
     * Greptile's list and create endpoints return them.
     *
     * @param  array<array-key, mixed>  $review
     * @return array<string, mixed>
     */
    public function columnsForReview(array $review): array
    {
        $result = is_array($review['result'] ?? null) ? $review['result'] : [];
        $findings = is_array($result['findings'] ?? null) ? array_filter($result['findings'], is_array(...)) : null;
        $confidenceScore = $result['confidenceScore'] ?? null;

        return $this->columns(
            reviewId: is_string($review['id'] ?? null) ? $review['id'] : null,
            status: GreptileReviewStatus::fromGreptile($review['status'] ?? null),
            skipReason: $this->reason($review['skipReason'] ?? null),
            failureReason: $this->reason($review['failureReason'] ?? null),
            confidenceScore: is_int($confidenceScore) && $confidenceScore >= 0 && $confidenceScore <= 5 ? $confidenceScore : null,
            riskLevel: GreptileRiskLevel::fromGreptile($result['riskLevel'] ?? null),
            findingsCount: $findings === null ? null : count($findings),
            blockingFindingsCount: $findings === null ? null : count(array_filter(
                $findings,
                fn (array $finding): bool => in_array($finding['severity'] ?? null, self::BLOCKING_SEVERITIES, true),
            )),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function columns(
        ?string $reviewId = null,
        ?GreptileReviewStatus $status = null,
        ?string $skipReason = null,
        ?string $failureReason = null,
        ?int $confidenceScore = null,
        ?GreptileRiskLevel $riskLevel = null,
        ?int $findingsCount = null,
        ?int $blockingFindingsCount = null,
    ): array {
        return [
            'greptile_review_id' => $reviewId,
            'greptile_status' => $status,
            'greptile_skip_reason' => $skipReason,
            'greptile_failure_reason' => $failureReason,
            'greptile_confidence_score' => $confidenceScore,
            'greptile_risk_level' => $riskLevel,
            'greptile_findings_count' => $findingsCount,
            'greptile_blocking_findings_count' => $blockingFindingsCount,
        ];
    }

    /**
     * Greptile's reason codes, such as `CREDITS_EXHAUSTED`, kept as they are.
     */
    private function reason(mixed $reason): ?string
    {
        return is_string($reason) && $reason !== '' ? mb_substr($reason, 0, 100) : null;
    }
}
