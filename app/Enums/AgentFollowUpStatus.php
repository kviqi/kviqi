<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a follow-up an agent scheduled stands. A follow-up starts one run, once.
 */
#[TypeScript]
enum AgentFollowUpStatus: string
{
    case Scheduled = 'scheduled';
    case Started = 'started';
    case Cancelled = 'cancelled';
}
