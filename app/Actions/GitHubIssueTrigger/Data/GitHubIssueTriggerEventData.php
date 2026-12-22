<?php

namespace App\Actions\GitHubIssueTrigger\Data;

use App\Enums\GitHubIssueTriggerOutcome;
use App\Models\GitHubIssueTriggerEvent;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class GitHubIssueTriggerEventData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $trigger_public_id,
        public readonly string $repository_name,
        public readonly int $github_issue_number,
        public readonly string $github_issue_title,
        public readonly string $github_issue_url,
        public readonly string $label,
        public readonly GitHubIssueTriggerOutcome $outcome,
        public readonly ?string $task_public_id,
        public readonly ?string $run_public_id,
        public readonly ?string $reason,
        public readonly string $created_at,
    ) {}

    public static function fromModel(GitHubIssueTriggerEvent $event): self
    {
        $event->loadMissing(['trigger', 'repository', 'task', 'run']);

        return new self(
            id: $event->id,
            trigger_public_id: $event->trigger->public_id,
            repository_name: $event->repository->name,
            github_issue_number: $event->github_issue_number,
            github_issue_title: $event->github_issue_title,
            github_issue_url: $event->github_issue_url,
            label: $event->label,
            outcome: $event->outcome,
            task_public_id: $event->task?->public_id,
            run_public_id: $event->run?->public_id,
            reason: $event->reason,
            created_at: $event->created_at->toIso8601String(),
        );
    }
}
