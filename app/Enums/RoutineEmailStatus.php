<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How sending one routine email went: queued, being sent (claimed by one job), sent or failed.
 * An email waiting for approval is not one yet: it is the run's `send_email` approval.
 */
#[TypeScript]
enum RoutineEmailStatus: string
{
    case Queued = 'queued';
    case Sending = 'sending';
    case Sent = 'sent';
    case Failed = 'failed';
}
