<?php

namespace App\Actions\GitHubCiTrigger\Data;

use App\Enums\GitHubCiTriggerOutcome;
use App\Models\GitHubCiTriggerEvent;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class GitHubCiTriggerEventData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $trigger_public_id,
        public readonly string $repository_name,
        public readonly int $github_workflow_run_id,
        public readonly string $workflow_name,
        public readonly string $branch,
        public readonly string $head_sha,
        public readonly string $html_url,
        public readonly GitHubCiTriggerOutcome $outcome,
        public readonly ?string $task_public_id,
        public readonly ?string $run_public_id,
        public readonly ?string $reason,
        public readonly string $created_at,
    ) {}

    public static function fromModel(GitHubCiTriggerEvent $event): self
    {
        $event->loadMissing(['trigger', 'repository', 'task', 'run']);

        return new self(
            id: $event->id,
            trigger_public_id: $event->trigger->public_id,
            repository_name: $event->repository->name,
            github_workflow_run_id: $event->github_workflow_run_id,
            workflow_name: $event->workflow_name,
            branch: $event->branch,
            head_sha: $event->head_sha,
            html_url: $event->html_url,
            outcome: $event->outcome,
            task_public_id: $event->task?->public_id,
            run_public_id: $event->run?->public_id,
            reason: $event->reason,
            created_at: $event->created_at->toIso8601String(),
        );
    }
}
