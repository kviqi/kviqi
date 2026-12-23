<?php

namespace App\Actions\Greptile\Helpers;

use App\Enums\PullRequestReviewDecision;
use App\Models\Stack;

class GreptileMinimumScore
{
    /** What a stack approves from until an admin changes it. The `stacks` column has the same default. */
    public const int DEFAULT = 3;

    /** Greptile scores a pull request out of this. */
    public const int HIGHEST = 5;

    /**
     * The lowest Greptile score that approves a pull request in the stack.
     */
    public function forStack(int $stackId): int
    {
        return (int) Stack::query()->whereKey($stackId)->value('greptile_minimum_score');
    }

    /**
     * What Greptile's review means in a stack with this minimum: a P0 or P1 finding or a score
     * under it asks for changes. Null when it can't tell: the review has no findings list, or no
     * score while the stack asks for more than the default.
     */
    public static function verdict(?int $score, ?int $blockingCount, int $minimumScore): ?PullRequestReviewDecision
    {
        return match (true) {
            $blockingCount > 0, $score !== null && $score < $minimumScore => PullRequestReviewDecision::ChangesRequested,
            $blockingCount === null, $score === null && $minimumScore > self::DEFAULT => null,
            default => PullRequestReviewDecision::Approved,
        };
    }
}
