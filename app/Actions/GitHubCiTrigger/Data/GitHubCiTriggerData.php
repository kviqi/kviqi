<?php

namespace App\Actions\GitHubCiTrigger\Data;

use App\Models\GitHubCiTrigger;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class GitHubCiTriggerData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $repository_public_id,
        public readonly string $repository_name,
        public readonly string $container_public_id,
        public readonly string $container_name,
        public readonly string $agent_public_id,
        public readonly string $agent_name,
        public readonly ?string $agent_avatar_emoji,
        public readonly string $branch,
        public readonly ?string $workflow_name,
        public readonly int $max_runs_per_hour,
        public readonly bool $enabled,
        public readonly string $webhook_url,
        public readonly bool $has_webhook_secret,
        public readonly string $created_at,
    ) {}

    public static function fromModel(GitHubCiTrigger $trigger): self
    {
        $trigger->loadMissing(['repository', 'container', 'agent.user']);

        return new self(
            public_id: $trigger->public_id,
            repository_public_id: $trigger->repository->public_id,
            repository_name: $trigger->repository->name,
            container_public_id: $trigger->container->public_id,
            container_name: $trigger->container->name,
            agent_public_id: $trigger->agent->public_id,
            agent_name: $trigger->agent->name,
            agent_avatar_emoji: $trigger->agent->user?->avatar_emoji,
            branch: $trigger->branch,
            workflow_name: $trigger->workflow_name,
            max_runs_per_hour: $trigger->max_runs_per_hour,
            enabled: $trigger->enabled,
            webhook_url: $trigger->repository->webhookUrl(),
            has_webhook_secret: $trigger->repository->hasWebhookSecret(),
            created_at: $trigger->created_at->toIso8601String(),
        );
    }
}
