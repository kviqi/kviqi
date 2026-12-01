<?php

namespace App\Actions\AgentRun\Data;

use App\Enums\AgentRunStatus;
use App\Models\AiRun;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A run as the task's conversation shows it, with its steps.
 * Build it from a run loaded with `LoadAgentRunDetails`.
 */
#[TypeScript]
class AgentRunData extends Data
{
    /**
     * @param  string|null  $agent_public_id  null when the agent has been deleted
     * @param  string|null  $requester_name  who asked for the run, null when they are gone
     * @param  string|null  $requester_avatar_emoji  the requester's picture when it is an agent; people have none
     * @param  string|null  $comment_public_id  the comment whose mention started the run, null when something else started it or the comment is deleted
     * @param  string|null  $result_comment_public_id  the comment the run posted its result in, null until it has, or once the comment is deleted
     * @param  string|null  $answer  the agent's final answer: its last completed message, or the run's summary once it succeeded
     * @param  string|null  $started_at  when the first attempt started, null while queued
     * @param  string|null  $finished_at  when the run ended, null while it is active
     * @param  string|null  $progress_text  the latest progress line, only while the run is active
     * @param  int|null  $progress_percent  the latest progress percent (0 to 100), only while the run is active
     * @param  array<string, mixed>|null  $usage
     */
    public function __construct(
        public readonly string $public_id,
        public readonly AgentRunStatus $status,
        public readonly bool $is_active,
        public readonly string $agent_name,
        public readonly ?string $agent_public_id,
        public readonly ?string $agent_avatar_emoji,
        public readonly ?string $requester_name,
        public readonly ?string $requester_avatar_emoji,
        public readonly ?string $comment_public_id,
        public readonly ?string $result_comment_public_id,
        public readonly string $prompt,
        public readonly ?string $runtime_name,
        public readonly ?string $summary,
        public readonly ?string $answer,
        public readonly ?string $error_code,
        public readonly ?array $usage,
        public readonly ?float $cost_usd,
        public readonly ?string $started_at,
        public readonly ?string $finished_at,
        public readonly ?string $progress_text,
        public readonly ?int $progress_percent,
        public readonly string $created_at,
        public readonly string $updated_at,
    ) {}

    public static function fromModel(AiRun $run): self
    {
        $isActive = ! $run->status->isTerminal();
        $progress = $isActive ? ($run->latestProgressEvent->payload ?? []) : [];
        $message = $run->latestMessageEvent->payload['text'] ?? null;
        $percent = $progress['percent'] ?? null;
        $progressText = $progress['text'] ?? $progress['message'] ?? null;

        return new self(
            public_id: $run->public_id,
            status: $run->status,
            is_active: $isActive,
            agent_name: (string) ($run->agent_snapshot['name'] ?? ''),
            agent_public_id: $run->agent?->public_id,
            agent_avatar_emoji: $run->agent?->user?->avatar_emoji,
            requester_name: $run->requester?->name,
            requester_avatar_emoji: $run->requester?->avatar_emoji,
            comment_public_id: $run->comment?->public_id,
            result_comment_public_id: $run->resultComment?->public_id,
            prompt: $run->prompt,
            runtime_name: $run->runtime?->name,
            summary: $run->summary,
            answer: is_string($message) && $message !== ''
                ? $message
                : ($run->status === AgentRunStatus::Succeeded ? $run->summary : null),
            error_code: $run->error_code,
            usage: $run->usage,
            cost_usd: $run->cost_usd,
            started_at: $run->startedAt()?->toIso8601String(),
            finished_at: $run->finishedAt()?->toIso8601String(),
            progress_text: is_string($progressText) && $progressText !== '' ? $progressText : null,
            progress_percent: is_numeric($percent) ? max(0, min(100, (int) round((float) $percent))) : null,
            created_at: $run->created_at->toIso8601String(),
            updated_at: $run->updated_at->toIso8601String(),
        );
    }
}
