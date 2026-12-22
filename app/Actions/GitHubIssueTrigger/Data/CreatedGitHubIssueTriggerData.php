<?php

namespace App\Actions\GitHubIssueTrigger\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Returned when a GitHub issue trigger is created. `webhook_secret` is populated only when a
 * fresh secret was generated for the repository; otherwise the existing repository secret stays.
 */
#[TypeScript]
class CreatedGitHubIssueTriggerData extends Data
{
    public function __construct(
        public readonly GitHubIssueTriggerData $trigger,
        public readonly string $webhook_url,
        public readonly ?string $webhook_secret,
    ) {}
}
