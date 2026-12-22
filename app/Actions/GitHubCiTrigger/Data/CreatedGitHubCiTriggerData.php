<?php

namespace App\Actions\GitHubCiTrigger\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Returned when a GitHub CI failure trigger is created. `webhook_secret` is populated only when a
 * fresh secret was generated for the repository; otherwise the existing repository secret stays.
 */
#[TypeScript]
class CreatedGitHubCiTriggerData extends Data
{
    public function __construct(
        public readonly GitHubCiTriggerData $trigger,
        public readonly string $webhook_url,
        public readonly ?string $webhook_secret,
    ) {}
}
