<?php

namespace App\Actions\AgentRun\Helpers;

use App\Enums\PullRequestReviewDecision;

/**
 * What a code review run decided, from the "Verdict:" line its review starts with.
 */
class ReadReviewVerdict
{
    /**
     * What a code review run is asked to start its review with, so kviqi can read its verdict.
     */
    public const string INSTRUCTION = 'Start your review with one line: "Verdict: approve" if it can be merged as it is, or "Verdict: changes requested" if something must change first.';

    /**
     * The verdict in a review's first "Verdict:" line: approved or changes requested, or null when it has none.
     */
    public function handle(?string $review): ?PullRequestReviewDecision
    {
        if ($review === null || preg_match('/^\W*verdict\W*:\W*(approved?|changes requested)\b/im', $review, $match) !== 1) {
            return null;
        }

        return str_starts_with(strtolower($match[1]), 'approve') ? PullRequestReviewDecision::Approved : PullRequestReviewDecision::ChangesRequested;
    }
}
