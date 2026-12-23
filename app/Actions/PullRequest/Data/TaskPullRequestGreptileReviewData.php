<?php

namespace App\Actions\PullRequest\Data;

use App\Actions\Greptile\Helpers\GreptileMinimumScore;
use App\Enums\GreptileReviewStatus;
use App\Enums\GreptileRiskLevel;
use App\Enums\PullRequestReviewDecision;
use App\Models\TaskPullRequest;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Greptile's newest review of a pull request, as last read from Greptile. A null `status` means
 * Greptile had no review of it. The score, risk and findings are only set for a completed review;
 * `minimum_score` is the lowest score that approves a pull request in the stack, `verdict` what a
 * completed review means there (null when it can't tell), and
 * `skip_reason` and `failure_reason` are Greptile's own codes, such as `CREDITS_EXHAUSTED`.
 */
#[TypeScript]
class TaskPullRequestGreptileReviewData extends Data
{
    public function __construct(
        public readonly ?GreptileReviewStatus $status,
        public readonly ?string $skip_reason,
        public readonly ?string $failure_reason,
        public readonly ?int $confidence_score,
        public readonly int $minimum_score,
        public readonly ?PullRequestReviewDecision $verdict,
        public readonly ?GreptileRiskLevel $risk_level,
        public readonly ?int $findings_count,
        public readonly ?int $blocking_findings_count,
        public readonly string $synced_at,
    ) {}

    /**
     * The pull request's Greptile review, or null when Greptile has not been asked about it yet.
     */
    public static function fromModel(TaskPullRequest $pullRequest, int $minimumScore): ?self
    {
        if ($pullRequest->greptile_synced_at === null) {
            return null;
        }

        return new self(
            status: $pullRequest->greptile_status,
            skip_reason: $pullRequest->greptile_skip_reason,
            failure_reason: $pullRequest->greptile_failure_reason,
            confidence_score: $pullRequest->greptile_confidence_score,
            minimum_score: $minimumScore,
            verdict: $pullRequest->greptile_status === GreptileReviewStatus::Completed
                ? GreptileMinimumScore::verdict($pullRequest->greptile_confidence_score, $pullRequest->greptile_blocking_findings_count, $minimumScore)
                : null,
            risk_level: $pullRequest->greptile_risk_level,
            findings_count: $pullRequest->greptile_findings_count,
            blocking_findings_count: $pullRequest->greptile_blocking_findings_count,
            synced_at: $pullRequest->greptile_synced_at->toIso8601String(),
        );
    }
}
