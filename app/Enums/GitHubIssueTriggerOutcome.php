<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum GitHubIssueTriggerOutcome: string
{
    case Started = 'started';
    case SkippedDuplicate = 'skipped_duplicate';
    case SkippedRateLimited = 'skipped_rate_limited';
    case SkippedDisabled = 'skipped_disabled';
    case SkippedAgentUnavailable = 'skipped_agent_unavailable';
    case SkippedContainerUnavailable = 'skipped_container_unavailable';
}
