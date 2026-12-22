<?php

namespace App\Actions\GitHubIssueTrigger\Data;

use App\Models\GitHubIssueTrigger;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CreateGitHubIssueTriggerData extends Data
{
    public function __construct(
        public readonly string $repository_public_id,
        public readonly string $container_public_id,
        public readonly string $agent_public_id,
        public readonly string $label,
        public readonly int $max_runs_per_hour = GitHubIssueTrigger::DEFAULT_MAX_RUNS_PER_HOUR,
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
            'label' => ['bail', 'required', 'string', 'max:100', 'regex:/\S/'],
            'max_runs_per_hour' => ['sometimes', 'integer', 'min:1', 'max:'.GitHubIssueTrigger::MAX_RUNS_PER_HOUR_LIMIT],
            'enabled' => ['sometimes', 'boolean'],
        ];
    }
}
