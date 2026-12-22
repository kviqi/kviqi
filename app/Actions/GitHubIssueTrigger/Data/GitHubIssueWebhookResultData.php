<?php

namespace App\Actions\GitHubIssueTrigger\Data;

use App\Enums\GitHubIssueTriggerOutcome;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class GitHubIssueWebhookResultData extends Data
{
    public function __construct(
        public readonly bool $ok,
        public readonly string $status,
        public readonly ?GitHubIssueTriggerOutcome $outcome = null,
        public readonly ?string $task_public_id = null,
        public readonly ?string $run_public_id = null,
        public readonly ?string $reason = null,
    ) {}
}
