<?php

namespace App\Actions\GitHubCiTrigger\Data;

use App\Actions\Repository\Data\UpsertRepositoryData;
use App\Models\GitHubCiTrigger;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CreateGitHubCiTriggerData extends Data
{
    public function __construct(
        public readonly string $repository_public_id,
        public readonly string $container_public_id,
        public readonly string $agent_public_id,
        public readonly ?string $branch = null,
        public readonly ?string $workflow_name = null,
        public readonly int $max_runs_per_hour = GitHubCiTrigger::DEFAULT_MAX_RUNS_PER_HOUR,
        public readonly bool $enabled = true,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'repository_public_id' => ['bail', 'required', 'string', 'size:10'],
            'container_public_id' => ['bail', 'required', 'string', 'size:8'],
            'agent_public_id' => ['bail', 'required', 'string', 'size:10'],
            'branch' => ['nullable', 'string', 'max:255', 'regex:'.UpsertRepositoryData::BRANCH_PATTERN],
            'workflow_name' => ['nullable', 'string', 'max:150'],
            'max_runs_per_hour' => ['sometimes', 'integer', 'min:1', 'max:'.GitHubCiTrigger::MAX_RUNS_PER_HOUR_LIMIT],
            'enabled' => ['sometimes', 'boolean'],
        ];
    }
}
