<?php

namespace App\Actions\AgentRuntime\Helpers;

use App\Actions\AgentRuntime\Data\RuntimeAttemptReportData;
use App\Actions\AgentRuntime\SyncRuntime;
use App\Enums\AgentRunStatus;
use App\Models\AiRunAttempt;
use App\Models\AiRuntime;

/**
 * Reports what happened on a hosted runtime's attempt (Cursor Cloud, or an API machine) as a
 * runtime's sync would, numbering its events after the ones already reported.
 */
class ReportHostedAttempt
{
    public function __construct(
        private readonly SyncRuntime $syncRuntime,
    ) {}

    /**
     * @param  list<array{0: string, 1: array<string, mixed>}>  $events  each event's type and payload
     * @param  array<string, mixed>  $result  the attempt's end, such as `state` and `summary`
     */
    public function events(AiRuntime $runtime, AiRunAttempt $attempt, array $events, array $result = []): void
    {
        $this->syncRuntime->applyReport($runtime, RuntimeAttemptReportData::from([
            'attempt' => $attempt->public_id,
            'events' => array_map(fn (array $event, int $index): array => [
                'seq' => $attempt->last_seq + 1 + $index,
                'type' => $event[0],
                'payload' => $event[1],
            ], $events, array_keys($events)),
            ...$result,
        ]));

        $attempt->refresh();
    }

    /**
     * @param  array<string, mixed>|null  $usage  what the run used, with `total_cost_usd` for its cost
     */
    public function succeeded(AiRuntime $runtime, AiRunAttempt $attempt, ?string $summary, ?string $pullRequestUrl = null, ?array $usage = null): void
    {
        $this->events($runtime, $attempt, [['run.completed', []]], array_filter([
            'state' => AgentRunStatus::Succeeded->value,
            'summary' => $summary,
            'pull_request_url' => $pullRequestUrl,
            'usage' => $usage,
        ], fn (mixed $value): bool => $value !== null));
    }

    /**
     * @param  array<string, mixed>|null  $usage  what the run used before it failed
     */
    public function failed(AiRuntime $runtime, AiRunAttempt $attempt, string $errorCode, string $message, ?array $usage = null): void
    {
        $this->events($runtime, $attempt, [['run.failed', ['message' => $message, 'error_code' => $errorCode]]], array_filter([
            'state' => AgentRunStatus::Failed->value,
            'error_code' => $errorCode,
            'usage' => $usage,
        ], fn (mixed $value): bool => $value !== null));
    }
}
