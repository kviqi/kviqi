<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a run is for: doing the work, or, for a coding agent set to plan first, planning it with
 * the person before anyone writes code (reading the code, never changing it).
 */
#[TypeScript]
enum AgentRunPurpose: string
{
    case Work = 'work';
    case Plan = 'plan';
}
