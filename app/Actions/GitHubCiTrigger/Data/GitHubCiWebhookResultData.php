<?php

namespace App\Actions\GitHubCiTrigger\Data;

use App\Enums\GitHubCiTriggerOutcome;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class GitHubCiWebhookResultData extends Data
{
    public function __construct(
        public readonly bool $ok,
        public readonly string $status,
        public readonly ?GitHubCiTriggerOutcome $outcome = null,
        public readonly ?string $task_public_id = null,
        public readonly ?string $run_public_id = null,
        public readonly ?string $reason = null,
    ) {}
}
