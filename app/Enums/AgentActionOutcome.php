<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What became of an agent's write tool call: done straight away, or waiting for approval.
 */
#[TypeScript]
enum AgentActionOutcome: string
{
    case Done = 'done';
    case Pending = 'pending';
}
