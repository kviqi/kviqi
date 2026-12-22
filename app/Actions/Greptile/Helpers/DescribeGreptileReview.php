<?php

namespace App\Actions\Greptile\Helpers;

use App\Enums\GreptileRiskLevel;

/**
 * Turns Greptile's completed review into a code review run's review, starting with the verdict
 * line `ReadReviewVerdict` reads: changes requested when Greptile found a P0 or P1 problem or
 * scored the pull request under `MIN_APPROVING_SCORE`, approve otherwise. It reads the score and
 * findings as the pull request's Greptile badge does. A review with no result gets no verdict,
 * so lanes leave the task where it is.
 */
class DescribeGreptileReview
{
    /** The lowest confidence score (out of 5) that can approve a pull request. */
    public const int MIN_APPROVING_SCORE = 3;

    /** Findings listed per group; the rest are counted. */
    private const int MAX_LISTED_FINDINGS = 10;

    /** Greptile's summary is cut to this length. */
    private const int MAX_SUMMARY_CHARACTERS = 4000;

    public function __construct(
        private readonly FetchGreptilePullRequestReview $fetchGreptilePullRequestReview,
    ) {}

    /**
     * @param  array<array-key, mixed>  $review  Greptile's Review object
     */
    public function handle(array $review): string
    {
        if (! is_array($review['result'] ?? null)) {
            return 'Greptile finished without a review kviqi could read. Look for its comments on the pull request.';
        }

        $columns = $this->fetchGreptilePullRequestReview->columnsForReview($review);
        $score = $columns['greptile_confidence_score'];
        $approves = $columns['greptile_blocking_findings_count'] === 0 && ($score === null || $score >= self::MIN_APPROVING_SCORE);

        [$blocking, $others] = collect(is_array($review['result']['findings'] ?? null) ? $review['result']['findings'] : [])
            ->filter(fn (mixed $finding): bool => is_array($finding))
            ->partition(fn (array $finding): bool => in_array($finding['severity'] ?? null, FetchGreptilePullRequestReview::BLOCKING_SEVERITIES, true));

        $summary = is_string($review['result']['body'] ?? null) ? trim($review['result']['body']) : '';

        return implode("\n\n", array_filter([
            $approves ? 'Verdict: approve' : 'Verdict: changes requested',
            $this->headline($score, $columns['greptile_risk_level'], (int) $columns['greptile_findings_count'], (int) $columns['greptile_blocking_findings_count']),
            $summary === '' ? null : mb_strimwidth($summary, 0, self::MAX_SUMMARY_CHARACTERS, '…'),
            $this->findingList('Blocking findings (P0 or P1)', $blocking->all()),
            $this->findingList('Other findings', $others->all()),
        ]));
    }

    private function headline(?int $score, ?GreptileRiskLevel $riskLevel, int $findingsCount, int $blockingCount): string
    {
        $parts = [
            $score === null ? 'Greptile reviewed the pull request' : "Greptile scored the pull request {$score}/5",
            $riskLevel === null ? null : "risk {$riskLevel->value}",
            $findingsCount === 0 ? 'no findings' : $findingsCount.' '.($findingsCount === 1 ? 'finding' : 'findings').($blockingCount > 0 ? " ({$blockingCount} blocking)" : ''),
        ];

        return implode(', ', array_filter($parts)).'. Its comments are on the pull request.';
    }

    /**
     * @param  array<int, array<array-key, mixed>>  $findings
     */
    private function findingList(string $heading, array $findings): ?string
    {
        if ($findings === []) {
            return null;
        }

        $lines = array_map(fn (array $finding): string => '- '.$this->finding($finding), array_slice($findings, 0, self::MAX_LISTED_FINDINGS));
        $hidden = count($findings) - self::MAX_LISTED_FINDINGS;

        if ($hidden > 0) {
            $lines[] = "- and {$hidden} more";
        }

        return "**{$heading}**\n".implode("\n", $lines);
    }

    /**
     * One finding as "P1 Missing null check (`app/Foo.php:12`)".
     *
     * @param  array<array-key, mixed>  $finding
     */
    private function finding(array $finding): string
    {
        $severity = is_string($finding['severity'] ?? null) ? $finding['severity'].' ' : '';
        $title = is_string($finding['title'] ?? null) && $finding['title'] !== '' ? $finding['title'] : 'Untitled finding';
        $path = is_string($finding['filePath'] ?? null) ? $finding['filePath'] : null;
        $line = is_int($finding['lineStart'] ?? null) ? ':'.$finding['lineStart'] : '';

        return $severity.$title.($path === null ? '' : " (`{$path}{$line}`)");
    }
}
