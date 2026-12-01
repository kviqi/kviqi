<?php

namespace App\Actions\AgentRun\Data;

use App\Enums\AgentRunStatus;
use App\Models\AiRun;
use App\Models\Container;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A run in an agent's history, with the task it worked on. The task fields are null when the
 * run has no task, or the viewer can no longer see it.
 */
#[TypeScript]
class AgentRunSummaryData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly AgentRunStatus $status,
        public readonly bool $is_active,
        public readonly string $prompt,
        public readonly ?string $task_public_id,
        public readonly ?string $task_title,
        public readonly ?string $container_public_id,
        public readonly ?string $container_name,
        public readonly ?float $cost_usd,
        public readonly ?string $started_at,
        public readonly ?string $finished_at,
        public readonly string $created_at,
    ) {}

    /**
     * Reads the loaded `task` and the attempt times (see `AiRun::startedAt()`). `$container` is
     * the one the viewer sees the task in.
     */
    public static function fromModel(AiRun $run, ?Container $container): self
    {
        $task = $run->task;

        return new self(
            public_id: $run->public_id,
            status: $run->status,
            is_active: ! $run->status->isTerminal(),
            prompt: $run->prompt,
            task_public_id: $task?->public_id,
            task_title: $task?->title,
            container_public_id: $task === null ? null : $container?->public_id,
            container_name: $task === null ? null : $container?->name,
            cost_usd: $run->cost_usd,
            started_at: $run->startedAt()?->toIso8601String(),
            finished_at: $run->finishedAt()?->toIso8601String(),
            created_at: $run->created_at->toIso8601String(),
        );
    }
}
